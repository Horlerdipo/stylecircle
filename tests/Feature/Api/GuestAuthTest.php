<?php

use App\Models\User;

test('a guest can start a session with only a name', function () {
    $response = $this->postJson('/api/v1/auth/guest', [
        'name' => 'Ada',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.name', 'Ada')
        ->assertJsonPath('user.is_guest', true)
        ->assertJsonStructure(['user' => ['id', 'name'], 'token']);

    $this->assertDatabaseHas('users', [
        'name' => 'Ada',
        'is_guest' => true,
        'email' => null,
    ]);
});

test('a guest can upgrade to a full account in place', function () {
    $guest = User::factory()->create([
        'is_guest' => true,
        'email' => null,
        'password' => null,
    ]);

    $response = $this->actingAs($guest)->postJson('/api/v1/auth/upgrade', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.email', 'ada@example.com')
        ->assertJsonPath('data.is_guest', false);

    $user = $guest->refresh();

    expect($user->is_guest)->toBeFalse()
        ->and($user->email)->toBe('ada@example.com')
        ->and($user->id)->toBe($guest->id);
});

test('a registered user cannot upgrade again', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/v1/auth/upgrade', [
        'email' => 'other@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertStatus(409)
        ->assertJsonPath('error.code', 'ALREADY_REGISTERED');
});
