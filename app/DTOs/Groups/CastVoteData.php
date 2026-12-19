<?php

namespace App\DTOs\Groups;

final readonly class CastVoteData
{
    public function __construct(public int $value) {}

    public function isValid(): bool
    {
        return in_array($this->value, [1, -1], true);
    }
}
