<?php

namespace App\DTOs\Extract;

final readonly class ExtractGarmentData
{
    public function __construct(
        public ?string $sourceLookId,
        public string $idempotencyKey,
    ) {}
}
