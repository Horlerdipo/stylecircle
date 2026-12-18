<?php

use App\Actions\Vto\CreateVtoSession;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Jobs\StartVtoTryOn;
use App\Models\Garment;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Models\VtoSession;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    Queue::fake();

    $this->user = User::factory()->create();
    $this->photo = ProfilePhoto::factory()->for($this->user)->create();
    $this->garment = Garment::factory()->create();
});

test('a miss creates a queued session and dispatches a priority job', function () {
    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );

    expect($session->status)->toBe(VtoStatus::Queued)
        ->and($session->priority)->toBe(5)
        ->and($session->idempotency_key)->toStartWith('sc-'.$session->id);

    $this->assertDatabaseHas('vto_sessions', [
        'id' => $session->id,
        'status' => VtoStatus::Queued->value,
    ]);

    Queue::assertPushedOn('vto', StartVtoTryOn::class);
});

test('look renders use the high priority queue', function () {
    app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Look,
        null,
        null,
        10,
    );

    Queue::assertPushedOn('vto-high', StartVtoTryOn::class);
});

test('a second request for the same inputs attaches to the in-flight session', function () {
    $action = app(CreateVtoSession::class);

    $first = $action->handle($this->user, $this->garment, $this->photo, VtoKind::Extract);
    $second = $action->handle($this->user, $this->garment, $this->photo, VtoKind::Extract);

    expect($second->id)->toBe($first->id);
    $this->assertDatabaseCount('vto_sessions', 1);
});

test('a succeeded result is returned from cache without a new render', function () {
    $cacheKey = hash('sha256', $this->photo->sha256.$this->garment->image_sha256.$this->garment->title);

    $cached = new VtoSession([
        'kind' => VtoKind::Extract,
        'requester_id' => $this->user->id,
        'garment_id' => $this->garment->id,
        'profile_photo_id' => $this->photo->id,
        'cache_key' => $cacheKey,
        'status' => VtoStatus::Succeeded,
        'priority' => 5,
        'result_path' => 'vto/cached.jpg',
        'result_expires_at' => now()->addDay(),
        'completed_at' => now()->subMinute(),
        'queued_at' => now()->subMinutes(2),
    ]);
    $cached->id = (string) Str::ulid();
    $cached->idempotency_key = 'sc-'.$cached->id.'-1';
    $cached->save();

    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );

    expect($session->id)->toBe($cached->id);
    $this->assertDatabaseCount('vto_sessions', 1);
    Queue::assertNothingPushed();
});

test('unsupported garments cannot be tried on', function () {
    $this->garment->update(['vto_supported' => false]);

    app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );
})->throws(ApiException::class);

test('a cached expired result is rendered again', function () {
    $cacheKey = hash('sha256', $this->photo->sha256.$this->garment->image_sha256.$this->garment->title);

    $expired = new VtoSession([
        'kind' => VtoKind::Extract,
        'requester_id' => $this->user->id,
        'garment_id' => $this->garment->id,
        'profile_photo_id' => $this->photo->id,
        'cache_key' => $cacheKey,
        'status' => VtoStatus::Succeeded,
        'priority' => 5,
        'result_path' => 'vto/old.jpg',
        'result_expires_at' => now()->subDay(),
        'completed_at' => now()->subDays(31),
        'queued_at' => now()->subDays(31),
    ]);
    $expired->id = (string) Str::ulid();
    $expired->idempotency_key = 'sc-'.$expired->id.'-1';
    $expired->save();

    $session = app(CreateVtoSession::class)->handle(
        $this->user,
        $this->garment,
        $this->photo,
        VtoKind::Extract,
    );

    expect($session->id)->not->toBe($expired->id);
    Queue::assertPushed(StartVtoTryOn::class);
});
