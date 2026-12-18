<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $group->hasMember($user->id);
    }

    public function participate(User $user, Group $group): bool
    {
        return $group->isActive() && $group->hasMember($user->id);
    }

    public function update(User $user, Group $group): bool
    {
        return $group->isOwnedBy($user);
    }

    public function remix(User $user, Group $group): bool
    {
        return $group->isActive() && $group->isOwnedBy($user);
    }

    public function close(User $user, Group $group): bool
    {
        return $group->isActive() && $group->isOwnedBy($user);
    }

    public function invite(User $user, Group $group): bool
    {
        return $group->isOwnedBy($user);
    }

    public function removeMember(User $user, Group $group): bool
    {
        return $group->isOwnedBy($user);
    }
}
