<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\DTOs\Groups\UpdateGroupData;
use App\Models\Group;

final class UpdateGroup
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(Group $group, UpdateGroupData $data): Group
    {
        $group->fill($data->toAttributes());

        $changed = array_keys($group->getDirty());

        if ($changed === []) {
            return $group;
        }

        $group->save();

        $this->recordEvent->handle($group, new GroupEventData('GroupUpdated', [
            'fields' => $changed,
        ]));

        $group->refresh();

        return $group;
    }
}
