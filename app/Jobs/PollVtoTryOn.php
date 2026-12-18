<?php

namespace App\Jobs;

use App\Enums\VtoStatus;
use App\Events\VtoSessionCompleted;
use App\Events\VtoSessionFailed;
use App\Models\VtoSession;
use App\Services\Clothsy\ClothsyException;
use App\Services\Clothsy\ClothsyGateway;
use App\Support\Disks;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class PollVtoTryOn implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public string $sessionId) {}

    public function handle(ClothsyGateway $clothsy): void
    {
        $session = VtoSession::with('garment')->find($this->sessionId);

        if (! $session || $session->status !== VtoStatus::Processing || ! $session->clothsy_tryon_id) {
            return;
        }

        if ($session->started_at?->lt(now()->subMinutes(5))) {
            $this->failSession($session, 'TIMEOUT', 'The try-on took too long. Try again.');

            return;
        }

        try {
            $result = $clothsy->getTryOn($session->clothsy_tryon_id);
        } catch (ClothsyException $e) {
            if ($e->isRetryable() && $session->attempts < 3) {
                $this->release(10);

                return;
            }

            $this->failSession($session, $e->errorCode, $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->failSession($session, 'POLL_FAILED', 'The try-on status could not be checked.');

            return;
        }

        match ($result['status']) {
            'success' => $this->succeed($session, (string) ($result['resultUrl'] ?? '')),
            'failed' => $this->failSession(
                $session,
                'TRYON_FAILED',
                (string) ($result['message'] ?? 'The try-on failed. Your credit has been returned.'),
            ),
            default => self::dispatch($session->id)
                ->onQueue($this->queue ?? 'vto')
                ->delay(now()->addSeconds($this->pollDelay())),
        };
    }

    private function succeed(VtoSession $session, string $resultUrl): void
    {
        if ($resultUrl === '') {
            $this->failSession($session, 'RESULT_MISSING', 'Clothsy returned no image.');

            return;
        }

        try {
            $image = $this->download($resultUrl);

            $disk = Disks::privateDisk();
            $resultPath = "vto/{$session->id}/result.jpg";
            $thumbnailPath = "vto/{$session->id}/thumb.jpg";

            $disk->put($resultPath, $image, ['visibility' => 'private']);
            $disk->put($thumbnailPath, $this->thumbnail($image), ['visibility' => 'private']);
        } catch (Throwable $e) {
            report($e);
            $this->failSession($session, 'RESULT_DOWNLOAD_FAILED', 'The try-on image could not be stored.');

            return;
        }

        $session->forceFill([
            'status' => VtoStatus::Succeeded,
            'result_path' => $resultPath,
            'result_expires_at' => now()->addDays(30),
            'completed_at' => now(),
            'error_code' => null,
            'error_message' => null,
        ])->save();

        Cache::forget('vto:lock:'.$session->cache_key);

        event(new VtoSessionCompleted($session));
    }

    private function download(string $url): string
    {
        // In mock mode the result is already on our public disk, so skip HTTP.
        if (config('services.clothsy.mock')) {
            $path = Str::after($url, '/storage/');
            $bytes = Disks::publicDisk()->get($path);

            if ($bytes !== null) {
                return $bytes;
            }
        }

        return Http::timeout(30)->get($url)->throw()->body();
    }

    private function thumbnail(string $image): string
    {
        $source = @imagecreatefromstring($image);

        if ($source === false) {
            return $image;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 400 / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 80);
        $bytes = (string) ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($source);

        return $bytes;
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
