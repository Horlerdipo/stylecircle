<?php

namespace App\DTOs\Groups;

use App\Models\Vote;

final readonly class VoteOutcome
{
    public function __construct(
        public ?Vote $vote,
        public GarmentTally $tally,
        public int $seq,
    ) {}
}
