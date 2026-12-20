<?php

namespace App\DTOs\Groups;

use App\Models\Comment;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\Outcome;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class GroupSnapshot
{
    /**
     * @param  Collection<int, User>  $members
     * @param  Collection<int, Garment>  $garments
     * @param  Collection<int, Comment>  $comments
     */
    public function __construct(
        public Group $group,
        public Collection $members,
        public ?Look $look,
        public Collection $garments,
        public Tallies $tallies,
        public Collection $comments,
        public int $lastSeq,
        public ?Outcome $outcome,
    ) {}
}
