<?php

namespace App\Actions\Groups;

use App\Enums\GroupStatus;
use App\Models\Group;

final class ExpireGroups
{
    public function handle(): int
    {
        return Group::query()
            ->where('status', GroupStatus::Active->value)
            ->where('expires_at', '<', now())
            ->update(['status' => GroupStatus::Expired->value]);
    }
}
