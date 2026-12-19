<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

beforeEach(function () {
    config([
        'broadcasting.default' => 'pusher',
        'broadcasting.connections.pusher' => [
            'driver' => 'pusher',
            'key' => 'test-key',
            'secret' => 'test-secret',
            'app_id' => '123456',
            'options' => [
                'cluster' => 'mt1',
                'useTLS' => false,
                'host' => '127.0.0.1',
                'port' => 8080,
                'scheme' => 'http',
            ],
        ],
    ]);

    // The test env boots with the null broadcaster, so re-register the
    // channels file against the pusher driver configured above.
    Broadcast::purge();
    require base_path('routes/channels.php');

    $this->group = Group::factory()->create();
    $this->owner = $this->group->owner;

    $this->group->members()->attach($this->owner->id, [
        'role' => 'owner',
        'status' => 'active',
        'joined_at' => now(),
    ]);
});

test('an active member can authorise the presence channel', function () {
    $this->actingAs($this->owner)
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'presence-group.'.$this->group->id,
        ])
        ->assertOk()
        ->assertJsonStructure(['auth', 'channel_data']);
});

test('an outsider cannot authorise the presence channel', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'presence-group.'.$this->group->id,
        ])
        ->assertForbidden();
});

test('a pending member cannot authorise the presence channel', function () {
    $pending = User::factory()->create();

    $this->group->members()->attach($pending->id, [
        'role' => 'member',
        'status' => 'pending',
        'joined_at' => null,
    ]);

    $this->actingAs($pending)
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'presence-group.'.$this->group->id,
        ])
        ->assertForbidden();
});

test('a user cannot authorise another users private channel', function () {
    $other = User::factory()->create();

    $this->actingAs($this->owner)
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-user.'.$other->id,
        ])
        ->assertForbidden();
});
