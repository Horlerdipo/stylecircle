<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class ApiException extends Exception
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 400,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        $payload = [
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->getMessage(),
            ],
        ];

        if ($this->retryAfter !== null) {
            $payload['error']['retry_after'] = $this->retryAfter;
        }

        return response()->json($payload, $this->status, $this->retryAfter ? ['Retry-After' => $this->retryAfter] : []);
    }

    public static function invalid(string $code, string $message, int $status = 400): self
    {
        return new self($code, $message, $status);
    }
}
