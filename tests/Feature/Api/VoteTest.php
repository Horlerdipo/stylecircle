<?php

use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\JoinGroup;
use App\DTOs\Groups\CreateGroupData;
use App\Enums\GarmentCategory;
use App\Events\GroupEventBroadcast;
use App\Models\Garment;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();
    Event::fake([GroupEventBroadcast::class]);

    $this->owner = User::factory()->create();
    ProfilePhoto::factory()->for($this->owner)->create([
        'storage_path' => 'photos/owner.jpg',
    ]);

    $this->garment = Garment::factory()->create([
        'category' => GarmentCategory::Top,
        'image_path' => 'garments/top.jpg',
    ]);

    $this->group = app(CreateGroup::class)->handle($this->owner, new CreateGroupData(
        title: 'Vote circle',
        description: null,
        garmentIds: [$this->garment->id],
        confidenceBefore: null,
    ));

    $this->friend = User::factory()->create();
    app(JoinGroup::class)->handle($this->friend, $this->group->invite_code);
});

test('a member can cast a yes vote and the tally is returned', function () {
    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1])
        ->assertOk()
        ->assertJsonPath('data.tally.yes', 1)
        ->assertJsonPath('data.tally.no', 0)
        ->assertJsonPath('data.tally.mine', 1);

    $this->assertDatabaseHas('votes', [
        'group_id' => $this->group->id,
        'garment_id' => $this->garment->id,
        'user_id' => $this->friend->id,
        'value' => 1,
    ]);
});

test('changing a vote updates the same row and tallies', function () {
    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1]);

    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => -1])
        ->assertOk()
        ->assertJsonPath('data.tally.yes', 0)
        ->assertJsonPath('data.tally.no', 1)
        ->assertJsonPath('data.tally.mine', -1);

    $this->assertDatabaseCount('votes', 1);
});

test('repeating the same vote does not append another event', function () {
    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1])
        ->assertOk();

    $seq = $this->group->fresh()->event_seq;

    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1])
        ->assertOk();

    expect($this->group->fresh()->event_seq)->toBe($seq);
});

test('a vote records and broadcasts a VoteCast event', function () {
    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1])
        ->assertOk();

    $this->assertDatabaseHas('group_events', [
        'group_id' => $this->group->id,
        'type' => 'VoteCast',
    ]);

    Event::assertDispatched(
        GroupEventBroadcast::class,
        fn (GroupEventBroadcast $event) => $event->type === 'VoteCast',
    );
});

test('a member can retract a vote', function () {
    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1]);

    $this->actingAs($this->friend)
        ->deleteJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote")
        ->assertOk()
        ->assertJsonPath('data.value', null)
        ->assertJsonPath('data.tally.yes', 0)
        ->assertJsonPath('data.tally.mine', null);

    $this->assertDatabaseCount('votes', 0);
    $this->assertDatabaseHas('group_events', ['group_id' => $this->group->id, 'type' => 'VoteRetracted']);
});

test('tallies are readable for a member', function () {
    Vote::create([
        'group_id' => $this->group->id,
        'garment_id' => $this->garment->id,
        'user_id' => $this->owner->id,
        'value' => 1,
    ]);

    $this->actingAs($this->friend)
        ->getJson("/api/v1/groups/{$this->group->id}/tallies")
        ->assertOk()
        ->assertJsonPath("data.{$this->garment->id}.yes", 1)
        ->assertJsonPath("data.{$this->garment->id}.mine", null);
});

test('outsiders cannot vote', function () {
    $this->actingAs(User::factory()->create())
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1])
        ->assertForbidden();
});

test('votes are rejected for garments outside the group', function () {
    $outsiderGarment = Garment::factory()->create(['category' => GarmentCategory::Bottom]);

    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$outsiderGarment->id}/vote", ['value' => 1])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'GARMENT_NOT_IN_GROUP');
});

test('invalid vote values are rejected', function () {
    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 5])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_FAILED');
});

test('vote events are replayable for reconnect', function () {
    $this->actingAs($this->friend)
        ->putJson("/api/v1/groups/{$this->group->id}/garments/{$this->garment->id}/vote", ['value' => 1]);

    $events = $this->actingAs($this->owner)
        ->getJson("/api/v1/groups/{$this->group->id}/events?after_seq=1")
        ->assertOk()
        ->json('data');

    expect(collect($events)->pluck('type'))->toContain('VoteCast');
});
