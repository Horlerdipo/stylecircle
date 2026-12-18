<?php

namespace App\Services\Clothsy;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ClothsyClient implements ClothsyGateway
{
    public function upload(string $absolutePath): array
    {
        $handle = fopen($absolutePath, 'r');

        if ($handle === false) {
            throw new ClothsyException('IMAGE_READ_FAILED', 'The photo could not be read.');
        }

        try {
            $response = $this->http()
                ->attach('file', $handle, basename($absolutePath))
                ->post('/images');
        } finally {
            fclose($handle);
        }

        $this->guard($response);

        /** @var array{id: string, expiresAt?: string} $data */
        $data = $response->json();

        return $data;
    }

    public function createTryOn(array $body, string $idempotencyKey): array
    {
        $response = $this->http()
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->post('/tryons', $body + ['consent' => true]);

        // 202 is the expected async answer; a 200 means idempotent replay.
        if ($response->status() === 202 || $response->successful()) {
            /** @var array{id: string, status: string, pollUrl?: string} $data */
            $data = $response->json();

            return $data;
        }

        throw ClothsyException::fromResponse($response);
    }

    public function getTryOn(string $tryOnId): array
    {
        $response = $this->http()->get("/tryons/{$tryOnId}");

        $this->guard($response);

        /** @var array{id: string, status: string, resultUrl?: string|null, message?: string} $data */
        $data = $response->json();

        return $data;
    }

    private function http(): PendingRequest
    {
        $baseUrl = config('services.clothsy.base_url');
        $key = config('services.clothsy.key');
        $timeout = config('services.clothsy.timeout');

        return Http::baseUrl(is_string($baseUrl) ? $baseUrl : 'https://api.clothsyai.fabricvton.com/api/v1')
            ->withToken(is_string($key) ? $key : '')
            ->timeout(is_numeric($timeout) ? (int) $timeout : 20)
            ->acceptJson();
    }

    private function guard(Response $response): void
    {
        if ($response->failed()) {
            throw ClothsyException::fromResponse($response);
        }
    }
}
