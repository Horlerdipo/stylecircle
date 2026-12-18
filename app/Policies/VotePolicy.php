<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vote;

class VotePolicy
{
    public function delete(User $user, Vote $vote): bool
    {
        return $vote->user_id === $user->id;
    }
}
