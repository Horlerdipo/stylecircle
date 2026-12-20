<?php

use App\Actions\Groups\CastVote;
use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\JoinGroup;
use App\DTOs\Groups\CastVoteData;
use App\DTOs\Groups\CreateGroupData;
use App\Enums\GarmentCategory;
use App\Enums\LookStatus;
use App\Events\GroupEventBroadcast;
use App\Jobs\StartVtoTryOn;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();
    Event::fake([GroupEventBroadcast::class]);
    Cache::flush();

    $this->owner = User::factory()->create();
    ProfilePhoto::factory()->for($this->owner)->create(['storage_path' => 'photos/owner.jpg']);

    $this->top = Garment::factory()->create(['category' => GarmentCategory::Top]);
    $this->bottom = Garment::factory()->create(['category' => GarmentCategory::Bottom]);
    $this->dress = Garment::factory()->create(['category' => GarmentCategory::Dress]);

    $this->group = app(CreateGroup::class)->handle($this->owner, new CreateGroupData(
        title: 'Remix circle',
        description: null,
        garmentIds: [$this->top->id],
        confidenceBefore: null,
    ));
});

function remixUrl(Group $group): string
{
    return "/api/v1/groups/{$group->id}/looks";
}

test('the owner can add a garment and a new version becomes current', function () {
    $this->actingAs($this->owner)
        ->postJson(remixUrl($this->group), [
            'base_version' => 1,
            'add' => [$this->bottom->id],
            'note' => 'Added trousers',
        ])
        ->assertStatus(202)
        ->assertJsonPath('data.version', 2)
        ->assertJsonPath('data.status', LookStatus::Rendering->value);

    $current = $this->group->fresh()->currentLook()->with('garments')->first();

    expect($current->version)->toBe(2)
        ->and($current->parent_look_id)->not->toBeNull()
        ->and($current->garments)->toHaveCount(2);

    $this->assertDatabaseHas('group_events', [
        'group_id' => $this->group->id,
        'type' => 'GarmentRemixed',
    ]);
    Queue::assertPushedOn('vto-high', StartVtoTryOn::class);
});

test('a stale base version is rejected', function () {
    $this->actingAs($this->owner)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'add' => [$this->bottom->id],
    ])->assertStatus(202);

    $this->actingAs($this->owner)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'add' => [$this->dress->id],
    ])->assertStatus(409)
        ->assertJsonPath('error.code', 'STALE_LOOK');
});

test('only the owner can remix', function () {
    $friend = User::factory()->create();
    app(JoinGroup::class)->handle($friend, $this->group->invite_code);

    $this->actingAs($friend)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'add' => [$this->bottom->id],
    ])->assertForbidden();
});

test('a swap replaces the garment in the same slot', function () {
    $this->actingAs($this->owner)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'swap' => [['out' => $this->top->id, 'in' => $this->dress->id]],
    ])->assertStatus(202);

    $current = $this->group->fresh()->currentLook()->with('garments')->first();

    expect($current->garments->pluck('id')->all())->toBe([$this->dress->id]);

    Event::assertDispatched(
        GroupEventBroadcast::class,
        fn (GroupEventBroadcast $event) => $event->type === 'GarmentRemixed'
            && in_array($this->dress->id, $event->payload['added'], true)
            && in_array($this->top->id, $event->payload['removed'], true),
    );
});

test('a garment can be removed', function () {
    $group = app(CreateGroup::class)->handle($this->owner, new CreateGroupData(
        title: 'Two piece',
        description: null,
        garmentIds: [$this->top->id, $this->bottom->id],
        confidenceBefore: null,
    ));

    $this->actingAs($this->owner)->postJson(remixUrl($group), [
        'base_version' => 1,
        'remove' => [$this->bottom->id],
    ])->assertStatus(202);

    expect($group->fresh()->currentLook()->with('garments')->first()->garments->pluck('id')->all())
        ->toBe([$this->top->id]);
});

test('restoring an old look appends a new version with its garments', function () {
    $this->actingAs($this->owner)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'add' => [$this->bottom->id],
    ])->assertStatus(202);

    $v1 = Look::query()->where('group_id', $this->group->id)->where('version', 1)->firstOrFail();

    $response = $this->actingAs($this->owner)
        ->postJson("/api/v1/groups/{$this->group->id}/looks/{$v1->id}/restore")
        ->assertStatus(202)
        ->assertJsonPath('data.version', 3);

    $current = $this->group->fresh()->currentLook()->with('garments')->first();

    expect($current->version)->toBe(3)
        ->and($current->garments->pluck('id')->all())->toBe([$this->top->id])
        ->and($current->note)->toBe('Restored v1');

    $this->assertDatabaseHas('group_events', [
        'group_id' => $this->group->id,
        'type' => 'LookRestored',
    ]);
});

test('votes survive remixes because they are keyed by garment', function () {
    app(CastVote::class)->handle($this->owner, $this->group, $this->top, new CastVoteData(1));

    $this->actingAs($this->owner)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'add' => [$this->bottom->id],
    ])->assertStatus(202);

    $this->actingAs($this->owner)
        ->getJson("/api/v1/groups/{$this->group->id}")
        ->assertOk()
        ->assertJsonPath("data.tallies.{$this->top->id}.yes", 1)
        ->assertJsonPath("data.tallies.{$this->top->id}.mine", 1);
});

test('a look with no tryable garment is rejected', function () {
    $unsupported = Garment::factory()->create([
        'category' => GarmentCategory::Dress,
        'vto_supported' => false,
    ]);

    $this->actingAs($this->owner)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'swap' => [['out' => $this->top->id, 'in' => $unsupported->id]],
    ])->assertStatus(422)
        ->assertJsonPath('error.code', 'NO_TRYABLE_GARMENT');
});

test('the version history is listed newest first', function () {
    $this->actingAs($this->owner)->postJson(remixUrl($this->group), [
        'base_version' => 1,
        'add' => [$this->bottom->id],
    ])->assertStatus(202);

    $this->actingAs($this->owner)
        ->getJson(remixUrl($this->group))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.version', 2)
        ->assertJsonPath('data.1.version', 1);
});
