<?php

namespace App\Services\Clothsy;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ClothsyClient implements ClothsyGateway
{
    public function upload(string $absolutePath): array
    {
        $response = $this->http()
            ->attach('file', fopen($absolutePath, 'r'), basename($absolutePath))
            ->post('/images');

        $this->guard($response);

        return $response->json();
    }

    public function createTryOn(array $body, string $idempotencyKey): array
    {
        $response = $this->http()
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->post('/tryons', $body + ['consent' => true]);

        // 202 is the expected async answer; a 200 means idempotent replay.
        if ($response->status() === 202 || $response->successful()) {
            return $response->json();
        }

        throw ClothsyException::fromResponse($response);
    }

    public function getTryOn(string $tryOnId): array
    {
        $response = $this->http()->get("/tryons/{$tryOnId}");

        $this->guard($response);

        return $response->json();
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.clothsy.base_url'))
            ->withToken((string) config('services.clothsy.key'))
            ->timeout((int) config('services.clothsy.timeout', 20))
            ->acceptJson();
    }

    private function guard(Response $response): void
    {
        if ($response->failed()) {
            throw ClothsyException::fromResponse($response);
        }
    }
}
