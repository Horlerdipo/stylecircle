<?php

use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\JoinGroup;
use App\DTOs\Groups\CreateGroupData;
use App\Enums\GarmentCategory;
use App\Events\GroupEventBroadcast;
use App\Models\Comment;
use App\Models\Garment;
use App\Models\ProfilePhoto;
use App\Models\User;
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
        title: 'Comment circle',
        description: null,
        garmentIds: [$this->garment->id],
        confidenceBefore: null,
    ));

    $this->friend = User::factory()->create();
    app(JoinGroup::class)->handle($this->friend, $this->group->invite_code);
});

test('a member can comment on a garment and it is broadcast', function () {
    $this->actingAs($this->friend)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", [
            'body' => 'That jacket looks great on you.',
            'garment_id' => $this->garment->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.body', 'That jacket looks great on you.')
        ->assertJsonPath('data.user.id', $this->friend->id)
        ->assertJsonPath('data.garment.title', $this->garment->title);

    $this->assertDatabaseHas('comments', [
        'group_id' => $this->group->id,
        'user_id' => $this->friend->id,
        'garment_id' => $this->garment->id,
    ]);

    $this->assertDatabaseHas('group_events', [
        'group_id' => $this->group->id,
        'type' => 'CommentPosted',
    ]);

    Event::assertDispatched(
        GroupEventBroadcast::class,
        fn (GroupEventBroadcast $event) => $event->type === 'CommentPosted'
            && $event->payload['comment']['garment']['title'] === $this->garment->title,
    );
});

test('comments are rate limited per member', function () {
    $this->actingAs($this->friend)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", ['body' => 'First'])
        ->assertCreated();

    $this->actingAs($this->friend)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", ['body' => 'Second'])
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'RATE_LIMITED');

    $this->travel(3)->seconds();

    $this->actingAs($this->friend)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", ['body' => 'Third'])
        ->assertCreated();
});

test('replies are limited to one level', function () {
    $parent = $this->actingAs($this->friend)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", ['body' => 'Parent'])
        ->json('data.id');

    $reply = $this->actingAs($this->owner)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", [
            'body' => 'Reply',
            'parent_id' => $parent,
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($this->friend)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", [
            'body' => 'Nested reply',
            'parent_id' => $reply,
        ])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'INVALID_PARENT');
});

test('comments list supports the id cursor', function () {
    $first = Comment::create([
        'group_id' => $this->group->id,
        'user_id' => $this->owner->id,
        'body' => 'One',
    ]);

    Comment::create([
        'group_id' => $this->group->id,
        'user_id' => $this->owner->id,
        'body' => 'Two',
    ]);

    $this->actingAs($this->friend)
        ->getJson("/api/v1/groups/{$this->group->id}/comments?after={$first->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.body', 'Two');
});

test('the author can delete a comment, others cannot', function () {
    $commentId = $this->actingAs($this->friend)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", ['body' => 'Delete me'])
        ->json('data.id');

    $this->actingAs($this->owner)
        ->deleteJson("/api/v1/groups/{$this->group->id}/comments/{$commentId}")
        ->assertNoContent();

    $this->assertSoftDeleted('comments', ['id' => $commentId]);
    $this->assertDatabaseHas('group_events', [
        'group_id' => $this->group->id,
        'type' => 'CommentDeleted',
    ]);
});

test('a member cannot delete someone elses comment', function () {
    $commentId = $this->actingAs($this->owner)
        ->postJson("/api/v1/groups/{$this->group->id}/comments", ['body' => 'Mine'])
        ->json('data.id');

    $this->actingAs($this->friend)
        ->deleteJson("/api/v1/groups/{$this->group->id}/comments/{$commentId}")
        ->assertForbidden();
});
