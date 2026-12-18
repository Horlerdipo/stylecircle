<?php

use App\Actions\Vto\CreateVtoSession;
use App\Actions\Vto\PollVtoSession;
use App\Actions\Vto\StartVtoSession;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\RetryLater;
use App\Models\Garment;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Services\Clothsy\ClothsyGateway;
use App\Services\Clothsy\FakeClothsyClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    config([
        'filesystems.private_disk' => 'local',
        'filesystems.public_disk' => 'public',
        'services.clothsy.mock' => true,
    ]);

    Queue::fake();

    $this->user = User::factory()->create();
    $this->photo = ProfilePhoto::factory()->for($this->user)->create([
        'storage_path' => 'photos/me.jpg',
    ]);
    Storage::disk('local')->put('photos/me.jpg', 'photo-bytes');

    $this->garment = Garment::factory()->create([
        'image_path' => 'garments/denim.jpg',
        'title' => 'Cropped denim jacket',
    ]);
    Storage::disk('public')->put('garments/denim.jpg', 'garment-bytes');

    $this->gateway = new FakeClothsyClient;
    $this->app->instance(ClothsyGateway::class, $this->gateway);
});

test('a session moves from queued to succeeded with a private copy and thumbnail', function () {
    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );

    app(StartVtoSession::class)->handle($session->id);

    $session->refresh();

    expect($session->status)->toBe(VtoStatus::Processing)
        ->and($session->clothsy_tryon_id)->not->toBeNull()
        ->and($session->attempts)->toBe(1);

    $this->travel(5)->seconds();

    app(PollVtoSession::class)->handle($session->id);

    $session->refresh();

    expect($session->status)->toBe(VtoStatus::Succeeded)
        ->and($session->result_path)->toBe("vto/{$session->id}/result.jpg")
        ->and($session->completed_at)->not->toBeNull();

    Storage::disk('local')->assertExists($session->result_path);
    Storage::disk('local')->assertExists("vto/{$session->id}/thumb.jpg");
});

test('a failed try-on records the code and never stores an image', function () {
    $this->garment->update(['title' => '[fail] denim jacket']);

    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );

    app(StartVtoSession::class)->handle($session->id);
    $this->travel(5)->seconds();
    app(PollVtoSession::class)->handle($session->id);

    $session->refresh();

    expect($session->status)->toBe(VtoStatus::Failed)
        ->and($session->error_code)->toBe('TRYON_FAILED')
        ->and($session->result_path)->toBeNull();
});

test('the owner can read the session and the AI label, but nobody else can', function () {
    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );
    app(StartVtoSession::class)->handle($session->id);
    $this->travel(5)->seconds();
    app(PollVtoSession::class)->handle($session->id);

    $this->actingAs($this->user)
        ->getJson("/api/v1/vto-sessions/{$session->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'succeeded')
        ->assertJsonPath('data.ai_label', true)
        ->assertJsonPath('data.queue_position', null);

    $other = User::factory()->create();

    $this->actingAs($other)
        ->getJson("/api/v1/vto-sessions/{$session->id}")
        ->assertForbidden();
});

test('the result image is only reachable through a signed URL', function () {
    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );
    app(StartVtoSession::class)->handle($session->id);
    $this->travel(5)->seconds();
    app(PollVtoSession::class)->handle($session->id);

    $this->get("/api/v1/vto-sessions/{$session->id}/image")->assertForbidden();

    $url = URL::temporarySignedRoute('vto.image', now()->addHour(), [
        'session' => $session->id,
    ]);

    $this->get($url)
        ->assertOk()
        ->assertHeader('content-type', 'image/jpeg');
});

test('a queued session reports its queue position', function () {
    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );

    $this->actingAs($this->user)
        ->getJson("/api/v1/vto-sessions/{$session->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'queued')
        ->assertJsonPath('data.queue_position', 1);
});

test('start defers when the clothsy budget is exhausted', function () {
    Cache::flush();

    $window = (int) floor(now()->getTimestamp() / 60);
    Cache::put("token-bucket:clothsy:starts:{$window}", 10, 120);

    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );

    expect(fn () => app(StartVtoSession::class)->handle($session->id))
        ->toThrow(RetryLater::class);

    expect($session->refresh()->status)->toBe(VtoStatus::Queued);
});
