<?php

namespace App\Actions\Vto;

use App\Actions\Groups\RecordGroupEvent;
use App\DTOs\Groups\GroupEventData;
use App\Enums\LookStatus;
use App\Enums\VtoStatus;
use App\Events\VtoSessionCompleted;
use App\Models\VtoSession;
use App\Support\Disks;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

final class CompleteVtoSession
{
    public function __construct(private readonly FailVtoSession $fail) {}

    public function handle(VtoSession $session, string $resultUrl): void
    {
        if ($session->isFinished()) {
            return;
        }

        if ($resultUrl === '') {
            $this->fail->handle($session, 'RESULT_MISSING', 'Clothsy returned no image.');

            return;
        }

        try {
            $image = $this->download($resultUrl);

            $resultPath = "vto/{$session->id}/result.jpg";
            $thumbnailPath = "vto/{$session->id}/thumb.jpg";

            $disk = Disks::privateDisk();
            $disk->put($resultPath, $image, ['visibility' => 'private']);
            $disk->put($thumbnailPath, $this->thumbnail($image), ['visibility' => 'private']);
        } catch (Throwable $e) {
            report($e);
            $this->fail->handle($session, 'RESULT_DOWNLOAD_FAILED', 'The try-on image could not be stored.');

            return;
        }

        $session->forceFill([
            'status' => VtoStatus::Succeeded,
            'result_path' => $resultPath,
            'thumbnail_path' => $thumbnailPath,
            'result_expires_at' => now()->addDays(30),
            'completed_at' => now(),
            'error_code' => null,
            'error_message' => null,
        ])->save();

        Cache::forget('vto:lock:'.$session->cache_key);

        $this->markLook($session);

        event(new VtoSessionCompleted($session));
    }

    private function markLook(VtoSession $session): void
    {
        if ($session->look_id === null) {
            return;
        }

        $look = $session->look;

        if ($look === null) {
            return;
        }

        $look->forceFill([
            'status' => LookStatus::Ready,
            'result_path' => $session->result_path,
        ])->save();

        if ($session->group_id !== null && $session->group !== null) {
            app(RecordGroupEvent::class)->handle($session->group, new GroupEventData('LookReady', [
                'look_id' => $look->id,
                'version' => $look->version,
                'image_url' => VtoSession::signedImageUrl($session),
            ]));
        }
    }

    private function download(string $url): string
    {
        // In mock mode the result is already on our public disk, so skip HTTP.
        if (config('services.clothsy.mock') === true) {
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
}
