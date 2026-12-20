<?php

use App\Actions\Extract\ExtractGarment;
use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\JoinGroup;
use App\DTOs\Extract\ExtractGarmentData;
use App\DTOs\Groups\CreateGroupData;
use App\Enums\GarmentCategory;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Events\GroupEventBroadcast;
use App\Jobs\StartVtoTryOn;
use App\Models\Garment;
use App\Models\Group;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Models\VtoSession;
use App\Support\VtoCacheKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();
    Event::fake([GroupEventBroadcast::class]);
    Cache::flush();

    $this->owner = User::factory()->create();
    $this->photo = ProfilePhoto::factory()->for($this->owner)->create([
        'storage_path' => 'photos/owner.jpg',
    ]);

    $this->garment = Garment::factory()->create([
        'category' => GarmentCategory::Top,
        'image_path' => 'garments/top.jpg',
    ]);

    $this->group = app(CreateGroup::class)->handle($this->owner, new CreateGroupData(
        title: 'Extract circle',
        description: null,
        garmentIds: [$this->garment->id],
        confidenceBefore: null,
    ));

    $this->friend = User::factory()->create();
    $this->friendPhoto = ProfilePhoto::factory()->for($this->friend)->create([
        'storage_path' => 'photos/friend.jpg',
    ]);
    app(JoinGroup::class)->handle($this->friend, $this->group->invite_code);

    $this->makeSession = function (
        User $user,
        array $overrides = [],
    ): VtoSession {
        $session = new VtoSession([
            'kind' => VtoKind::Extract,
            'requester_id' => $user->id,
            'group_id' => $this->group->id,
            'garment_id' => $this->garment->id,
            'profile_photo_id' => $this->photo->id,
            'cache_key' => hash('sha256', Str::uuid()->toString()),
            'status' => VtoStatus::Succeeded,
            'priority' => 5,
            'result_path' => 'vto/test/result.jpg',
            'result_expires_at' => now()->addDay(),
            'queued_at' => now(),
            'completed_at' => now(),
            ...$overrides,
        ]);
        $session->id = (string) Str::ulid();
        $session->idempotency_key = 'sc-'.$session->id.'-1';
        $session->save();

        return $session;
    };
});

function extractUrl(Group $group, Garment $garment): string
{
    return "/api/v1/groups/{$group->id}/garments/{$garment->id}/extract";
}

test('a member can extract a garment and the session is queued', function () {
    $key = (string) Str::uuid();

    $response = $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => $key])
        ->postJson(extractUrl($this->group, $this->garment), [
            'source_look_id' => $this->group->current_look_id,
        ]);

    $response->assertStatus(202)
        ->assertJsonPath('data.status', VtoStatus::Queued->value);

    expect($response->json('data.queue_position'))->toBeInt()->toBeGreaterThan(0);

    $this->assertDatabaseHas('vto_sessions', [
        'requester_id' => $this->friend->id,
        'group_id' => $this->group->id,
        'garment_id' => $this->garment->id,
        'client_idempotency_key' => $key,
        'kind' => VtoKind::Extract->value,
    ]);

    Queue::assertPushed(StartVtoTryOn::class);
});

test('extract requires an idempotency key', function () {
    $this->actingAs($this->friend)
        ->postJson(extractUrl($this->group, $this->garment))
        ->assertStatus(400)
        ->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_REQUIRED');
});

test('replaying the same key returns the same session', function () {
    $key = (string) Str::uuid();

    $first = $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => $key])
        ->postJson(extractUrl($this->group, $this->garment))
        ->json('data.id');

    $second = $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => $key])
        ->postJson(extractUrl($this->group, $this->garment))
        ->json('data.id');

    expect($second)->toBe($first);
    expect(VtoSession::where('kind', VtoKind::Extract->value)->count())->toBe(1);
});

test('a cached result is returned with 200 and costs no quota', function () {
    $cacheKey = VtoCacheKey::for($this->friendPhoto, $this->garment);

    $cached = ($this->makeSession)($this->friend, [
        'cache_key' => $cacheKey,
        'profile_photo_id' => $this->friendPhoto->id,
    ]);

    $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson(extractUrl($this->group, $this->garment))
        ->assertOk()
        ->assertJsonPath('data.id', $cached->id);

    expect(VtoSession::where('kind', VtoKind::Extract->value)->count())->toBe(1);
});

test('extract needs an active photo', function () {
    $this->friendPhoto->forceFill(['is_active' => false])->save();

    $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson(extractUrl($this->group, $this->garment))
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'PROFILE_PHOTO_REQUIRED');
});

test('unsupported or foreign garments are rejected', function () {
    $this->garment->update(['vto_supported' => false]);

    $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson(extractUrl($this->group, $this->garment))
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'GARMENT_NOT_TRYABLE');

    $foreign = Garment::factory()->create(['category' => GarmentCategory::Bottom]);

    $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson(extractUrl($this->group, $foreign))
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'GARMENT_NOT_IN_GROUP');
});

test('the hourly quota blocks new renders but not replays', function () {
    config(['stylecircle.extract.per_hour' => 1]);

    $key = (string) Str::uuid();

    ($this->makeSession)($this->friend, ['client_idempotency_key' => $key]);

    $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => $key])
        ->postJson(extractUrl($this->group, $this->garment))
        ->assertOk();

    $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson(extractUrl($this->group, $this->garment))
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'EXTRACT_QUOTA');
});

test('a paused provider returns 503', function () {
    Cache::put('vto:paused', true, 300);

    $this->actingAs($this->friend)
        ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson(extractUrl($this->group, $this->garment))
        ->assertStatus(503)
        ->assertJsonPath('error.code', 'VTO_PAUSED');
});

test('the requester can share a finished extract exactly once', function () {
    $session = ($this->makeSession)($this->friend);

    $this->actingAs($this->friend)
        ->postJson("/api/v1/vto-sessions/{$session->id}/share")
        ->assertOk()
        ->assertJsonPath('data.is_shared', true);

    $this->actingAs($this->friend)
        ->postJson("/api/v1/vto-sessions/{$session->id}/share")
        ->assertOk();

    expect($session->refresh()->shared_to_group_at)->not->toBeNull();
    expect(VtoSession::query()->whereKey($session->id)->value('shared_to_group_at'))->not->toBeNull();
    expect(DB::table('group_events')
        ->where('group_id', $this->group->id)
        ->where('type', 'ExtractShared')
        ->count())->toBe(1);
});

test('only the requester can share or list their extracts', function () {
    $session = ($this->makeSession)($this->friend);

    $this->actingAs($this->owner)
        ->postJson("/api/v1/vto-sessions/{$session->id}/share")
        ->assertForbidden();

    $this->actingAs($this->friend)
        ->getJson("/api/v1/groups/{$this->group->id}/vto-sessions")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($this->owner)
        ->getJson("/api/v1/groups/{$this->group->id}/vto-sessions")
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('the action reports a cached hit', function () {
    $cacheKey = VtoCacheKey::for($this->friendPhoto, $this->garment);

    ($this->makeSession)($this->friend, [
        'cache_key' => $cacheKey,
        'profile_photo_id' => $this->friendPhoto->id,
    ]);

    $result = app(ExtractGarment::class)->handle(
        $this->friend,
        $this->group,
        $this->garment,
        new ExtractGarmentData(null, (string) Str::uuid()),
    );

    expect($result->cached)->toBeTrue();
});
