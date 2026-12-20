<?php

use App\Actions\Groups\ApproveMember;
use App\Actions\Groups\CloseGroup;
use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\ExpireGroups;
use App\Actions\Groups\JoinGroup;
use App\Actions\Vto\PurgeExpiredResults;
use App\DTOs\Groups\CloseGroupData;
use App\DTOs\Groups\CreateGroupData;
use App\Enums\GarmentCategory;
use App\Enums\GroupStatus;
use App\Enums\OutcomeDecision;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Events\GroupEventBroadcast;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Outcome;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Models\VtoSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();
    Event::fake([GroupEventBroadcast::class]);
    Cache::flush();

    $this->owner = User::factory()->create();
    ProfilePhoto::factory()->for($this->owner)->create(['storage_path' => 'photos/owner.jpg']);
    $this->garment = Garment::factory()->create(['category' => GarmentCategory::Top]);

    $this->group = app(CreateGroup::class)->handle($this->owner, new CreateGroupData(
        title: 'Close circle',
        description: null,
        garmentIds: [$this->garment->id],
        confidenceBefore: 2,
    ));
});

test('the owner can close the circle with an outcome', function () {
    $this->actingAs($this->owner)
        ->postJson("/api/v1/groups/{$this->group->id}/close", [
            'decision' => 'bought',
            'garment_id' => $this->garment->id,
            'confidence_after' => 5,
        ])
        ->assertOk()
        ->assertJsonPath('data.decision', 'bought')
        ->assertJsonPath('data.confidence_before', 2)
        ->assertJsonPath('data.confidence_after', 5)
        ->assertJsonPath('data.confidence_delta', 3);

    expect($this->group->fresh()->status)->toBe(GroupStatus::Closed)
        ->and(Outcome::firstOrFail()->decision)->toBe(OutcomeDecision::Bought);

    $this->assertDatabaseHas('group_events', [
        'group_id' => $this->group->id,
        'type' => 'GroupClosed',
    ]);
});

test('closing locks voting and commenting', function () {
    app(CloseGroup::class)->handle($this->owner, $this->group, new CloseGroupData(
        OutcomeDecision::Skipped,
        null,
        3,
    ));

    $this->actingAs($this->owner)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1])
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", ['body' => 'Too late'])
        ->assertForbidden();
});

test('only the owner can close the circle', function () {
    $friend = User::factory()->create();
    app(JoinGroup::class)->handle($friend, $this->group->invite_code);

    $this->actingAs($friend)
        ->postJson("/api/v1/groups/{$this->group->id}/close", ['decision' => 'skipped'])
        ->assertForbidden();
});

test('the outcome page renders for the owner and then shows the result', function () {
    $this->actingAs($this->owner)
        ->get("/groups/{$this->group->id}/outcome")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Outcome')
            ->where('canClose', true)
            ->where('outcome.decision', 'undecided'));

    app(CloseGroup::class)->handle($this->owner, $this->group, new CloseGroupData(
        OutcomeDecision::Bought,
        $this->garment->id,
        4,
    ));

    $this->actingAs($this->owner)
        ->get("/groups/{$this->group->id}/outcome")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Outcome')
            ->where('canClose', false)
            ->where('outcome.decision', 'bought')
            ->where('outcome.confidence_delta', 2));
});

test('the owner can approve or reject pending requests', function () {
    $this->group->update(['join_mode' => 'approval']);

    $friend = User::factory()->create();
    $result = app(JoinGroup::class)->handle($friend, $this->group->invite_code);

    expect($result->status->value)->toBe('pending');

    app(ApproveMember::class)->handle($this->group, $friend);
    $this->assertDatabaseHas('group_members', [
        'group_id' => $this->group->id,
        'user_id' => $friend->id,
        'status' => 'active',
    ]);

    $other = User::factory()->create();
    app(JoinGroup::class)->handle($other, $this->group->invite_code);

    $this->actingAs($this->owner)
        ->postJson("/api/v1/groups/{$this->group->id}/members/{$other->id}/reject")
        ->assertNoContent();

    $this->assertDatabaseHas('group_members', [
        'group_id' => $this->group->id,
        'user_id' => $other->id,
        'status' => 'removed',
    ]);
});

test('expired circles are marked expired', function () {
    $expired = Group::factory()->create([
        'status' => GroupStatus::Active,
        'expires_at' => now()->subDay(),
    ]);
    $active = Group::factory()->create([
        'status' => GroupStatus::Active,
        'expires_at' => now()->addDay(),
    ]);

    $count = app(ExpireGroups::class)->handle();

    expect($count)->toBeGreaterThanOrEqual(1)
        ->and($expired->fresh()->status)->toBe(GroupStatus::Expired)
        ->and($active->fresh()->status)->toBe(GroupStatus::Active);
});

test('expired try-on results are purged from storage', function () {
    Storage::disk('local')->put('vto/old/result.jpg', 'result');
    Storage::disk('local')->put('vto/old/thumb.jpg', 'thumb');

    $session = new VtoSession([
        'kind' => VtoKind::Extract,
        'requester_id' => $this->owner->id,
        'group_id' => $this->group->id,
        'garment_id' => $this->garment->id,
        'profile_photo_id' => ProfilePhoto::firstOrFail()->id,
        'cache_key' => hash('sha256', 'old'),
        'status' => VtoStatus::Succeeded,
        'priority' => 5,
        'result_path' => 'vto/old/result.jpg',
        'thumbnail_path' => 'vto/old/thumb.jpg',
        'result_expires_at' => now()->subDay(),
        'queued_at' => now()->subDays(2),
        'completed_at' => now()->subDays(2),
    ]);
    $session->id = (string) Str::ulid();
    $session->idempotency_key = 'sc-'.$session->id.'-1';
    $session->save();

    $purged = app(PurgeExpiredResults::class)->handle();

    expect($purged)->toBe(1);
    Storage::disk('local')->assertMissing('vto/old/result.jpg');
    expect($session->fresh()->result_path)->toBeNull();
});
