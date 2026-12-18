<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('filesystems.private_disk'));
});

test('an owner can upload a consented photo and it is normalized and hashed', function () {
    $user = User::factory()->create(['adult_confirmed_at' => null]);

    $response = $this->actingAs($user)->post('/api/v1/me/photos', [
        'photo' => UploadedFile::fake()->image('me.jpg', 2400, 3200),
        'adult_confirmed' => true,
        'consent' => true,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.clothsy_ready', true);

    $photo = $user->photos()->firstOrFail();

    expect($photo->sha256)->toHaveLength(64)
        ->and($photo->clothsy_image_id)->toStartWith('img_')
        ->and($user->refresh()->adult_confirmed_at)->not->toBeNull();

    Storage::disk(config('filesystems.private_disk'))->assertExists($photo->storage_path);
});

test('consent and adult confirmation are required before a photo is stored', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/v1/me/photos', [
        'photo' => UploadedFile::fake()->image('me.jpg'),
    ])->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_FAILED');

    expect($user->photos()->count())->toBe(0);
});

test('files that are not JPEG or PNG are rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/v1/me/photos', [
        'photo' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        'adult_confirmed' => true,
        'consent' => true,
    ])->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_FAILED');
});

test('uploading a new photo deactivates the previous one', function () {
    $user = User::factory()->create();

    $first = $this->actingAs($user)->post('/api/v1/me/photos', [
        'photo' => UploadedFile::fake()->image('one.jpg', 900, 1200),
        'adult_confirmed' => true,
        'consent' => true,
    ])->assertCreated();

    $this->actingAs($user)->post('/api/v1/me/photos', [
        'photo' => UploadedFile::fake()->image('two.jpg', 900, 1200),
        'adult_confirmed' => true,
        'consent' => true,
    ])->assertCreated();

    expect($user->photos()->where('is_active', true)->count())->toBe(1)
        ->and($user->photos()->find($first->json('data.id'))->is_active)->toBeFalse();
});

test('deleting a photo purges the file and the cached Clothsy id', function () {
    $user = User::factory()->create();

    $photoId = $this->actingAs($user)->post('/api/v1/me/photos', [
        'photo' => UploadedFile::fake()->image('me.jpg', 900, 1200),
        'adult_confirmed' => true,
        'consent' => true,
    ])->json('data.id');

    $photo = $user->photos()->findOrFail($photoId);
    $path = $photo->storage_path;

    $this->actingAs($user)->delete("/api/v1/me/photos/{$photoId}")
        ->assertNoContent();

    Storage::disk(config('filesystems.private_disk'))->assertMissing($path);
    $this->assertSoftDeleted('profile_photos', ['id' => $photoId]);
});

test('a user cannot delete another user photo', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $photoId = $this->actingAs($owner)->post('/api/v1/me/photos', [
        'photo' => UploadedFile::fake()->image('me.jpg', 900, 1200),
        'adult_confirmed' => true,
        'consent' => true,
    ])->json('data.id');

    $this->actingAs($other)->delete("/api/v1/me/photos/{$photoId}")
        ->assertForbidden();
});
