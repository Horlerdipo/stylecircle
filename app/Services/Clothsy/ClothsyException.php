<?php

namespace App\Services\Clothsy;

use Exception;
use Illuminate\Http\Client\Response;

class ClothsyException extends Exception
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly ?int $retryAfter = null,
        public readonly ?int $status = null,
    ) {
        parent::__construct($message);
    }

    public static function fromResponse(Response $response): self
    {
        $body = $response->json();
        $body = is_array($body) ? $body : [];

        $error = $body['error'] ?? null;
        $error = is_array($error) ? $error : [];

        $code = $error['code'] ?? $body['code'] ?? 'CLOTHSY_ERROR';
        $message = $error['message'] ?? $body['message'] ?? 'Clothsy request failed.';
        $retryAfterHeader = $response->header('Retry-After');

        return new self(
            is_string($code) ? $code : 'CLOTHSY_ERROR',
            is_string($message) ? $message : 'Clothsy request failed.',
            $retryAfterHeader !== '' ? (int) $retryAfterHeader : null,
            $response->status(),
        );
    }

    public function isRetryable(): bool
    {
        return in_array($this->status, [500, 502, 503], true)
            || in_array($this->errorCode, ['INTERNAL_ERROR', 'START_FAILED', 'UNAVAILABLE'], true);
    }

    public function isRateLimited(): bool
    {
        return $this->status === 429 || $this->errorCode === 'RATE_LIMITED';
    }

    public function isCreditFailure(): bool
    {
        return $this->status === 402 || $this->errorCode === 'INSUFFICIENT_CREDITS';
    }

    public function isGarmentRejected(): bool
    {
        return $this->errorCode === 'GARMENT_REJECTED';
    }

    public function isPersonRejected(): bool
    {
        return $this->errorCode === 'PERSON_PHOTO_REJECTED';
    }
}
