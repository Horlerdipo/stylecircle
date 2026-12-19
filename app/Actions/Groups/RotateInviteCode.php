<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\Models\Group;
use App\Support\InviteCode;

final class RotateInviteCode
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(Group $group): Group
    {
        $group->forceFill(['invite_code' => InviteCode::unique()])->save();

        $this->recordEvent->handle($group, new GroupEventData('GroupUpdated', [
            'fields' => ['invite_code'],
        ]));

        $group->refresh();

        return $group;
    }
}
