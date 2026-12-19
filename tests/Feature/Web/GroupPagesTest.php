<?php

use App\Enums\GarmentCategory;
use App\Models\Garment;
use App\Models\Group;
use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    $this->user = User::factory()->create();
    ProfilePhoto::factory()->for($this->user)->create([
        'storage_path' => 'photos/me.jpg',
    ]);

    $this->garment = Garment::factory()->create([
        'category' => GarmentCategory::Top,
        'image_path' => 'garments/top.jpg',
    ]);
});

test('the create page renders with the catalog and photo state', function () {
    $this->actingAs($this->user)
        ->get('/groups/new')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Create')
            ->has('garments', 1)
            ->where('hasPhoto', true));
});

test('the join page renders a group preview', function () {
    $group = Group::factory()->create(['owner_id' => $this->user->id]);

    $this->get("/c/{$group->invite_code}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Join')
            ->where('group.id', $group->id)
            ->where('inviteCode', $group->invite_code));
});

test('an invalid invite renders the not-found state', function () {
    $this->get('/c/doesnotexist')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Join')
            ->where('group', null));
});

test('a member sees the board page', function () {
    $group = Group::factory()->create([
        'owner_id' => $this->user->id,
        'current_look_id' => null,
    ]);

    $group->members()->attach($this->user->id, [
        'role' => 'owner',
        'status' => 'active',
        'joined_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->get("/groups/{$group->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Board')
            ->where('group.id', $group->id)
            ->where('canManage', true)
            ->has('members', 1));
});
