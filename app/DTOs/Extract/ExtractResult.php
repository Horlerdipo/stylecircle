<?php

namespace App\DTOs\Extract;

use App\Models\VtoSession;

final readonly class ExtractResult
{
    public function __construct(
        public VtoSession $session,
        public bool $cached,
    ) {}
}
