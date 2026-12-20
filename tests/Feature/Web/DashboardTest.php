<?php

use App\Models\Group;
use App\Models\ProfilePhoto;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('an unverified user still reaches the dashboard', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('hasPhoto', false)
            ->has('groups', 0));
});

test('the dashboard lists the groups the user belongs to', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();

    ProfilePhoto::factory()->for($member)->create(['storage_path' => 'photos/me.jpg']);

    $group = Group::factory()->create(['owner_id' => $owner->id, 'title' => 'Lagos date night']);
    $group->members()->attach($owner->id, [
        'role' => 'owner',
        'status' => 'active',
        'joined_at' => now(),
    ]);
    $group->members()->attach($member->id, [
        'role' => 'member',
        'status' => 'active',
        'joined_at' => now(),
    ]);

    Group::factory()->create(['title' => 'Not mine']);

    $this->actingAs($member)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('hasPhoto', true)
            ->has('groups', 1)
            ->where('groups.0.id', $group->id)
            ->where('groups.0.title', 'Lagos date night')
            ->where('groups.0.member_count', 2));
});
