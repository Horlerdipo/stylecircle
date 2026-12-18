<?php

namespace App\Services\Clothsy;

interface ClothsyGateway
{
    /**
     * Upload a person photo. Free, and the returned id is valid for 24 hours.
     *
     * @return array{id: string, expiresAt?: string}
     */
    public function upload(string $absolutePath): array;

    /**
     * Start an async try-on. The same key returns the earlier try-on without a
     * second charge, so retries must reuse it.
     *
     * @param  array{personImageId: string, garmentImageUrl: string, title: string}  $body
     * @return array{id: string, status: string, pollUrl?: string}
     */
    public function createTryOn(array $body, string $idempotencyKey): array;

    /**
     * @return array{id: string, status: string, resultUrl?: string|null, message?: string}
     */
    public function getTryOn(string $tryOnId): array;
}
