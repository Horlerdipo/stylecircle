<?php

namespace App\DTOs\Groups;

final readonly class GroupEventData
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $type,
        public array $payload = [],
    ) {}
}
