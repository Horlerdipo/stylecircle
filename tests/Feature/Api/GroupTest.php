<?php

use App\Enums\GarmentCategory;
use App\Enums\LookStatus;
use App\Enums\MemberStatus;
use App\Enums\VtoStatus;
use App\Jobs\StartVtoTryOn;
use App\Models\Garment;
use App\Models\Group;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    $this->owner = User::factory()->create();
    $this->photo = ProfilePhoto::factory()->for($this->owner)->create([
        'storage_path' => 'photos/owner.jpg',
    ]);
    Storage::disk('local')->put('photos/owner.jpg', 'photo-bytes');

    $this->top = Garment::factory()->create([
        'category' => GarmentCategory::Top,
        'image_path' => 'garments/top.jpg',
    ]);
    $this->bottom = Garment::factory()->create([
        'category' => GarmentCategory::Bottom,
        'image_path' => 'garments/bottom.jpg',
    ]);

    Storage::disk('public')->put('garments/top.jpg', 'top');
    Storage::disk('public')->put('garments/bottom.jpg', 'bottom');

    $this->createGroup = fn (User $owner, array $garmentIds, array $overrides = []) => $this
        ->actingAs($owner)
        ->postJson('/api/v1/groups', array_merge([
            'title' => 'Date night in Lagos',
            'description' => 'Help me pick.',
            'garment_ids' => $garmentIds,
            'confidence_before' => 2,
        ], $overrides));
});

test('creating a group builds look v1, queues a high priority render and logs the event', function () {
    $response = ($this->createGroup)($this->owner, [$this->top->id, $this->bottom->id]);

    $response->assertCreated()
        ->assertJsonPath('data.look.version', 1)
        ->assertJsonPath('data.look.status', LookStatus::Rendering->value);

    $group = Group::firstOrFail();

    expect($group->owner_id)->toBe($this->owner->id)
        ->and($group->current_look_id)->not->toBeNull()
        ->and(strlen($group->invite_code))->toBe(10);

    $this->assertDatabaseHas('looks', [
        'group_id' => $group->id,
        'version' => 1,
        'status' => LookStatus::Rendering->value,
    ]);
    $this->assertDatabaseCount('look_garments', 2);
    $this->assertDatabaseHas('outcomes', [
        'group_id' => $group->id,
        'confidence_before' => 2,
    ]);
    $this->assertDatabaseHas('vto_sessions', [
        'group_id' => $group->id,
        'status' => VtoStatus::Queued->value,
    ]);
    $this->assertDatabaseHas('group_events', [
        'group_id' => $group->id,
        'type' => 'LookRendering',
    ]);

    Queue::assertPushedOn('vto-high', StartVtoTryOn::class);
});

test('a group needs a consented photo before it can render', function () {
    $this->photo->forceFill(['is_active' => false])->save();

    ($this->createGroup)($this->owner, [$this->top->id])
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'PROFILE_PHOTO_REQUIRED');

    $this->assertDatabaseCount('groups', 0);
});

test('a group needs at least one tryable garment', function () {
    $this->top->update(['vto_supported' => false]);
    $this->bottom->update(['vto_supported' => false]);

    ($this->createGroup)($this->owner, [$this->top->id, $this->bottom->id])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'NO_TRYABLE_GARMENT');
});

test('two garments in the same slot are rejected', function () {
    $anotherTop = Garment::factory()->create(['category' => GarmentCategory::Top]);

    ($this->createGroup)($this->owner, [$this->top->id, $anotherTop->id])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'DUPLICATE_SLOT');
});

test('an invited friend can join an open group', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));
    $friend = User::factory()->create();

    $this->actingAs($friend)
        ->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code])
        ->assertOk()
        ->assertJsonPath('data.status', MemberStatus::Active->value)
        ->assertJsonPath('data.joined', true);

    $this->assertDatabaseHas('group_members', [
        'group_id' => $group->id,
        'user_id' => $friend->id,
        'status' => MemberStatus::Active->value,
    ]);
    $this->assertDatabaseHas('group_events', [
        'group_id' => $group->id,
        'type' => 'UserJoinedGroup',
    ]);
});

test('joining is idempotent for existing members', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));
    $friend = User::factory()->create();

    $this->actingAs($friend)->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code])->assertOk();
    $this->actingAs($friend)
        ->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code])
        ->assertOk()
        ->assertJsonPath('data.joined', false);

    expect($group->activeMembers()->count())->toBe(2);
});

test('approval mode leaves the friend pending', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));
    $this->actingAs($this->owner)
        ->patchJson("/api/v1/groups/{$group->id}", ['join_mode' => 'approval'])
        ->assertOk();

    $friend = User::factory()->create();

    $this->actingAs($friend)
        ->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code])
        ->assertStatus(202)
        ->assertJsonPath('data.status', MemberStatus::Pending->value);

    $this->actingAs($friend)->getJson("/api/v1/groups/{$group->id}")->assertForbidden();
});

test('a full or expired group cannot be joined', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));
    $group->update(['member_cap' => 1]);

    $friend = User::factory()->create();

    $this->actingAs($friend)
        ->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code])
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'GROUP_FULL');

    $group->update(['member_cap' => 10, 'expires_at' => now()->subDay()]);

    $this->actingAs($friend)
        ->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code])
        ->assertStatus(410)
        ->assertJsonPath('error.code', 'GROUP_EXPIRED');
});

test('the snapshot includes the look, garments, tallies and an etag', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));

    Vote::create([
        'group_id' => $group->id,
        'garment_id' => $this->top->id,
        'user_id' => $this->owner->id,
        'value' => 1,
    ]);

    $response = $this->actingAs($this->owner)->getJson("/api/v1/groups/{$group->id}");

    $response->assertOk()
        ->assertJsonPath('data.group.id', $group->id)
        ->assertJsonPath('data.look.version', 1)
        ->assertJsonPath('data.last_seq', $group->event_seq)
        ->assertJsonPath("data.tallies.{$this->top->id}.yes", 1)
        ->assertJsonPath("data.tallies.{$this->top->id}.mine", 1)
        ->assertJsonCount(1, 'data.garments');

    $etag = $response->headers->get('ETag');
    expect($etag)->not->toBeNull();

    $this->actingAs($this->owner)
        ->withHeaders(['If-None-Match' => $etag])
        ->getJson("/api/v1/groups/{$group->id}")
        ->assertStatus(304);
});

test('outsiders cannot read the snapshot', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));

    $this->actingAs(User::factory()->create())
        ->getJson("/api/v1/groups/{$group->id}")
        ->assertForbidden();
});

test('events can be replayed after a sequence number', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));
    $friend = User::factory()->create();
    $this->actingAs($friend)->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code]);

    $latest = $group->fresh();
    $events = $this->actingAs($this->owner)
        ->getJson("/api/v1/groups/{$group->id}/events?after_seq=1")
        ->assertOk()
        ->json('data');

    expect($events)->toHaveCount($latest->event_seq - 1)
        ->and($events[0]['type'])->toBe('UserJoinedGroup');
});

test('only the owner can update, rotate or remove members', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));
    $friend = User::factory()->create();
    $this->actingAs($friend)->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code]);

    $this->actingAs($friend)
        ->patchJson("/api/v1/groups/{$group->id}", ['title' => 'Hacked'])
        ->assertForbidden();

    $this->actingAs($friend)
        ->postJson("/api/v1/groups/{$group->id}/invite/rotate")
        ->assertForbidden();

    $this->actingAs($friend)
        ->deleteJson("/api/v1/groups/{$group->id}/members/{$this->owner->id}")
        ->assertForbidden();
});

test('the owner can rotate the invite code and remove a member', function () {
    $group = Group::findOrFail(($this->createGroup)($this->owner, [$this->top->id])->json('data.id'));
    $friend = User::factory()->create();
    $this->actingAs($friend)->postJson('/api/v1/groups/join', ['invite_code' => $group->invite_code]);

    $oldCode = $group->invite_code;

    $this->actingAs($this->owner)
        ->postJson("/api/v1/groups/{$group->id}/invite/rotate")
        ->assertOk();

    expect($group->fresh()->invite_code)->not->toBe($oldCode);

    $this->actingAs($friend)->postJson('/api/v1/groups/join', ['invite_code' => $oldCode])
        ->assertStatus(404);

    $this->actingAs($this->owner)
        ->deleteJson("/api/v1/groups/{$group->id}/members/{$friend->id}")
        ->assertNoContent();

    $this->actingAs($friend)->getJson("/api/v1/groups/{$group->id}")->assertForbidden();
});
