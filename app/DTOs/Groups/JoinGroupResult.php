<?php

namespace App\DTOs\Groups;

use App\Enums\MemberStatus;
use App\Models\Group;

final readonly class JoinGroupResult
{
    public function __construct(
        public Group $group,
        public MemberStatus $status,
        public bool $joined,
    ) {}
}
