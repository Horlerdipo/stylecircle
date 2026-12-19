<?php

namespace App\Actions\Groups;

use App\Models\Group;

final class UpdateGroup
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Group $group, array $data): Group
    {
        $group->fill($data);

        $changed = array_keys($group->getDirty());

        if ($changed === []) {
            return $group;
        }

        $group->save();

        $this->recordEvent->handle($group, 'GroupUpdated', [
            'fields' => $changed,
        ]);

        $group->refresh();

        return $group;
    }
}
