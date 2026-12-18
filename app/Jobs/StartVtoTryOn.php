<?php

namespace App\Jobs;

use App\Enums\VtoStatus;
use App\Events\VtoSessionFailed;
use App\Events\VtoSessionUpdated;
use App\Models\ProfilePhoto;
use App\Models\VtoSession;
use App\Services\Clothsy\ClothsyException;
use App\Services\Clothsy\ClothsyGateway;
use App\Support\Disks;
use App\Support\TokenBucket;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

class StartVtoTryOn implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public string $sessionId) {}

    public function handle(ClothsyGateway $clothsy): void
    {
        $session = VtoSession::with(['garment', 'profilePhoto', 'requester'])->find($this->sessionId);

        if (! $session || $session->isFinished()) {
            return;
        }

        if (Cache::get('vto:paused')) {
            $this->failSession($session, 'VTO_PAUSED', 'Live try-ons are paused while credits are unavailable.');

            return;
        }

        if (! TokenBucket::clothsyStarts()->take()) {
            $this->release(5);

            return;
        }

        $photo = $session->profilePhoto;

        if (! $photo instanceof ProfilePhoto) {
            $this->failSession($session, 'PROFILE_PHOTO_REQUIRED', 'Add a profile photo before trying this on.');

            return;
        }

        try {
            $imageId = $this->ensurePhotoUploaded($photo, $clothsy);

            $session->forceFill([
                'status' => VtoStatus::Processing,
                'started_at' => $session->started_at ?? now(),
                'attempts' => $session->attempts + 1,
            ])->save();

            event(new VtoSessionUpdated($session));

            $result = $clothsy->createTryOn([
                'personImageId' => $imageId,
                'garmentImageUrl' => $this->garmentUrl($session),
                'title' => $session->garment->title,
            ], $session->idempotency_key);

            $session->forceFill(['clothsy_tryon_id' => $result['id']])->save();

            PollVtoTryOn::dispatch($session->id)->onQueue($this->queue ?? 'vto')->delay(
                now()->addSeconds($this->pollDelay())
            );
        } catch (ClothsyException $e) {
            $this->handleClothsyFailure($session, $e);
        } catch (Throwable $e) {
            report($e);
            $this->failSession($session, 'START_FAILED', 'The try-on could not be started.');
        }
    }

    private function ensurePhotoUploaded(ProfilePhoto $photo, ClothsyGateway $clothsy): string
    {
        if ($photo->hasFreshClothsyImage()) {
            return (string) $photo->clothsy_image_id;
        }

        $disk = Disks::privateDisk();
        $temporary = tempnam(sys_get_temp_dir(), 'sc-vto-');

        try {
            file_put_contents($temporary, $disk->get($photo->storage_path));
            $upload = $clothsy->upload($temporary);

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

    private function garmentUrl(VtoSession $session): string
    {
        return Disks::publicDisk()->url($session->garment->image_path);
    }

    private function handleClothsyFailure(VtoSession $session, ClothsyException $e): void
    {
        if ($e->isRateLimited()) {
            $this->release($e->retryAfter ?? 30);

            return;
        }

        if ($e->isPersonRejected()) {
            $this->failSession($session, $e->errorCode, $e->getMessage());

            return;
        }

        if ($e->isGarmentRejected()) {
            $session->garment->update(['vto_supported' => false]);
            $this->failSession($session, $e->errorCode, $e->getMessage());

            return;
        }

        if ($e->isCreditFailure()) {
            Cache::put('vto:paused', true, now()->addMinutes(10));
            $this->failSession($session, 'INSUFFICIENT_CREDITS', 'Live try-ons are paused while credits are unavailable.');

            return;
        }

        if ($e->isRetryable() && $session->attempts < 3) {
            $this->release(2 ** max(1, $session->attempts) * 5);

            return;
        }

        $this->failSession($session, $e->errorCode, $e->getMessage());
    }

    private function failSession(VtoSession $session, string $code, string $message): void
    {
        $session->forceFill([
            'status' => VtoStatus::Failed,
            'error_code' => $code,
            'error_message' => $message,
            'completed_at' => now(),
        ])->save();

        Cache::forget('vto:lock:'.$session->cache_key);

        event(new VtoSessionFailed($session));
    }

    private function pollDelay(): int
    {
        $value = config('services.clothsy.poll_interval');

        return is_numeric($value) ? (int) $value : 2;
    }
}
