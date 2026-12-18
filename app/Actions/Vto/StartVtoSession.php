<?php

namespace App\Actions\Vto;

use App\Enums\VtoStatus;
use App\Events\VtoSessionUpdated;
use App\Exceptions\RetryLater;
use App\Jobs\PollVtoTryOn;
use App\Models\ProfilePhoto;
use App\Models\VtoSession;
use App\Services\Clothsy\ClothsyException;
use App\Services\Clothsy\ClothsyGateway;
use App\Support\Disks;
use App\Support\TokenBucket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class StartVtoSession
{
    public function __construct(
        private readonly ClothsyGateway $clothsy,
        private readonly FailVtoSession $fail,
    ) {}

    public function handle(string $sessionId): void
    {
        $session = VtoSession::with(['garment', 'profilePhoto', 'requester'])->find($sessionId);

        if (! $session instanceof VtoSession || $session->isFinished()) {
            return;
        }

        if (Cache::get('vto:paused')) {
            $this->fail->handle($session, 'VTO_PAUSED', 'Live try-ons are paused while credits are unavailable.');

            return;
        }

        if (! TokenBucket::clothsyStarts()->take()) {
            throw new RetryLater(5, 'Waiting for a Clothsy start token.');
        }

        $photo = $session->profilePhoto;

        if (! $photo instanceof ProfilePhoto) {
            $this->fail->handle($session, 'PROFILE_PHOTO_REQUIRED', 'Add a profile photo before trying this on.');

            return;
        }

        try {
            $imageId = $this->ensurePhotoUploaded($photo);

            $session->forceFill([
                'status' => VtoStatus::Processing,
                'started_at' => $session->started_at ?? now(),
                'attempts' => $session->attempts + 1,
            ])->save();

            event(new VtoSessionUpdated($session));

            $result = $this->clothsy->createTryOn([
                'personImageId' => $imageId,
                'garmentImageUrl' => Disks::publicDisk()->url($session->garment->image_path),
                'title' => $session->garment->title,
            ], $session->idempotency_key);

            $session->forceFill(['clothsy_tryon_id' => $result['id']])->save();

            PollVtoTryOn::dispatch($session->id)->onQueue('vto')->delay(now()->addSeconds($this->pollDelay()));
        } catch (ClothsyException $e) {
            $this->handleClothsyFailure($session, $e);
        } catch (Throwable $e) {
            report($e);
            $this->fail->handle($session, 'START_FAILED', 'The try-on could not be started.');
        }
    }

    private function ensurePhotoUploaded(ProfilePhoto $photo): string
    {
        if ($photo->hasFreshClothsyImage()) {
            return (string) $photo->clothsy_image_id;
        }

        $temporary = tempnam(sys_get_temp_dir(), 'sc-vto-');

        try {
            file_put_contents($temporary, Disks::privateDisk()->get($photo->storage_path));

            $upload = $this->clothsy->upload($temporary);

            $photo->forceFill([
                'clothsy_image_id' => $upload['id'],
                'clothsy_image_expires_at' => isset($upload['expiresAt'])
                    ? Carbon::parse($upload['expiresAt'])
                    : now()->addDay(),
            ])->save();

            return (string) $upload['id'];
        } finally {
            @unlink($temporary);
        }
    }

    private function handleClothsyFailure(VtoSession $session, ClothsyException $e): void
    {
        if ($e->isRateLimited()) {
            throw new RetryLater($e->retryAfter ?? 30, 'Clothsy rate limit reached.');
        }

        if ($e->isPersonRejected()) {
            $this->fail->handle($session, $e->errorCode, $e->getMessage());

            return;
        }

        if ($e->isGarmentRejected()) {
            $session->garment->update(['vto_supported' => false]);
            $this->fail->handle($session, $e->errorCode, $e->getMessage());

            return;
        }

        if ($e->isCreditFailure()) {
            Cache::put('vto:paused', true, now()->addMinutes(10));
            $this->fail->handle($session, 'INSUFFICIENT_CREDITS', 'Live try-ons are paused while credits are unavailable.');

            return;
        }

        if ($e->isRetryable() && $session->attempts < 3) {
            throw new RetryLater(2 ** max(1, $session->attempts) * 5, 'Clothsy is unavailable.');
        }

        $this->fail->handle($session, $e->errorCode, $e->getMessage());
    }

    private function pollDelay(): int
    {
        $value = config('services.clothsy.poll_interval');

        return is_numeric($value) ? (int) $value : 2;
    }
}
