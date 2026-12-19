<?php

namespace App\DTOs\Groups;

final readonly class GarmentTally
{
    public function __construct(
        public string $garmentId,
        public int $yes,
        public int $no,
        public ?int $mine,
    ) {}
}
