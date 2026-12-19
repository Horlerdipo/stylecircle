<?php

use App\Models\Garment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('an authenticated user can add a garment by upload', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/api/v1/garments', [
        'image' => UploadedFile::fake()->image('jacket.jpg', 900, 1200),
        'title' => 'Cropped denim jacket',
        'category' => 'outerwear',
        'merchant' => 'Lagos Denim Co',
        'price_minor' => 45000,
        'currency' => 'USD',
    ])->assertCreated()
        ->assertJsonPath('data.title', 'Cropped denim jacket')
        ->assertJsonPath('data.category', 'outerwear')
        ->assertJsonPath('data.vto_supported', true);

    $garment = Garment::firstOrFail();

    expect($garment->image_sha256)->toHaveLength(64);
    Storage::disk('public')->assertExists($garment->image_path);
});

test('garments can be added from an https product image', function () {
    $image = imagecreatetruecolor(200, 200);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    imagedestroy($image);

    Http::fake([
        'https://93.184.216.34/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
    ]);

    $this->actingAs(User::factory()->create())->postJson('/api/v1/garments', [
        'product_url' => 'https://93.184.216.34/jacket.png',
        'title' => 'Denim jacket',
        'category' => 'outerwear',
    ])->assertCreated()
        ->assertJsonPath('data.title', 'Denim jacket');

    expect(Garment::firstOrFail()->image_path)->toStartWith('garments/');
});

test('non-image uploads and non-image urls are rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/api/v1/garments', [
        'image' => UploadedFile::fake()->create('spec.pdf', 100, 'application/pdf'),
        'title' => 'Not a garment',
        'category' => 'top',
    ])->assertStatus(422);

    Http::fake([
        'https://93.184.216.34/*' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html']),
    ]);

    $this->actingAs($user)->postJson('/api/v1/garments', [
        'product_url' => 'https://93.184.216.34/page.html',
        'title' => 'Not a garment',
        'category' => 'top',
    ])->assertStatus(422)
        ->assertJsonPath('error.code', 'UNSUPPORTED_IMAGE');
});

test('the catalog can be filtered by search and category', function () {
    Garment::factory()->create(['title' => 'Silk slip dress', 'category' => 'dress']);
    Garment::factory()->create(['title' => 'Denim jacket', 'category' => 'outerwear']);

    $this->getJson('/api/v1/garments?q=denim')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Denim jacket');

    $this->getJson('/api/v1/garments?category=dress')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Silk slip dress');
});

test('only authenticated users can add garments', function () {
    $this->postJson('/api/v1/garments', [
        'title' => 'Jacket',
        'category' => 'outerwear',
        'product_url' => 'https://93.184.216.34/jacket.png',
    ])->assertUnauthorized();
});
