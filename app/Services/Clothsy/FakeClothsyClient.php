<?php

namespace App\Services\Clothsy;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Local stand-in for Clothsy. `CLOTHSY_MOCK=1` routes every call here so
 * development and the demo never spend a credit.
 */
class FakeClothsyClient implements ClothsyGateway
{
    public function upload(string $absolutePath): array
    {
        $id = 'img_'.Str::lower(Str::ulid());

        Cache::put("clothsy:mock:image:{$id}", [
            'path' => $absolutePath,
            'expires_at' => now()->addDay(),
        ], now()->addDay());

        return [
            'id' => $id,
            'expiresAt' => now()->addDay()->toIso8601String(),
        ];
    }

    public function createTryOn(array $body, string $idempotencyKey): array
    {
        $existing = Cache::get("clothsy:mock:idem:{$idempotencyKey}");

        if (is_string($existing)) {
            return ['id' => $existing, 'status' => 'pending', 'pollUrl' => "/tryons/{$existing}"];
        }

        $id = (string) Str::uuid();

        Cache::put("clothsy:mock:tryon:{$id}", [
            'body' => $body,
            'ready_at' => now()->addSeconds(2),
            'fails' => str_contains((string) $body['title'], '[fail]'),
        ], now()->addHour());

        Cache::put("clothsy:mock:idem:{$idempotencyKey}", $id, now()->addDay());

        return ['id' => $id, 'status' => 'pending', 'pollUrl' => "/tryons/{$id}"];
    }

    public function getTryOn(string $tryOnId): array
    {
        $state = Cache::get("clothsy:mock:tryon:{$tryOnId}");

        if (! is_array($state)) {
            return ['id' => $tryOnId, 'status' => 'failed', 'resultUrl' => null, 'message' => 'Unknown try-on.'];
        }

        if ($state['fails']) {
            return [
                'id' => $tryOnId,
                'status' => 'failed',
                'resultUrl' => null,
                'message' => 'The person photo was rejected. Your credit has been returned.',
            ];
        }

        if (now()->lt($state['ready_at'])) {
            return ['id' => $tryOnId, 'status' => 'pending'];
        }

        $path = "mock-tryons/{$tryOnId}.jpg";
        $disk = Storage::disk(config('filesystems.public_disk'));

        if (! $disk->exists($path)) {
            $disk->put($path, $this->renderPlaceholder((string) ($state['body']['title'] ?? 'Try-on')), 'public');
        }

        return [
            'id' => $tryOnId,
            'status' => 'success',
            'resultUrl' => $disk->url($path),
        ];
    }

    private function renderPlaceholder(string $title): string
    {
        $width = 600;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $shade = (int) (235 - ($y / $height) * 70);
            $color = imagecolorallocate($image, $shade, $shade - 6, $shade - 12);
            imageline($image, 0, $y, $width, $y, $color);
        }

        $ink = imagecolorallocate($image, 40, 40, 45);
        $muted = imagecolorallocate($image, 110, 110, 120);

        imagestring($image, 5, 40, 60, 'AI-generated try-on', $ink);
        imagestring($image, 4, 40, 100, Str::limit($title, 40), $muted);
        imagerectangle($image, 60, 180, $width - 60, $height - 120, $muted);
        imagestring($image, 3, 90, $height - 90, 'CLOTHSY_MOCK=1 placeholder render', $muted);

        ob_start();
        imagejpeg($image, null, 85);
        $bytes = (string) ob_get_clean();

        imagedestroy($image);

        return $bytes;
    }
}
