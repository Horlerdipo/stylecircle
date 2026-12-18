<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VtoSession;

class VtoSessionPolicy
{
    public function view(User $user, VtoSession $session): bool
    {
        return $session->requester_id === $user->id;
    }
}
