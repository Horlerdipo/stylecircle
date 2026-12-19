<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GarmentTally;
use App\DTOs\Groups\Tallies;
use App\Models\Group;
use App\Models\User;
use App\Models\Vote;

final class BuildTallies
{
    public function handle(Group $group, User $viewer): Tallies
    {
        $counts = [];

        Vote::query()
            ->where('group_id', $group->id)
            ->get(['garment_id', 'user_id', 'value'])
            ->each(function (Vote $vote) use (&$counts, $viewer) {
                $counts[$vote->garment_id] ??= ['yes' => 0, 'no' => 0, 'mine' => null];

                if ($vote->value === 1) {
                    $counts[$vote->garment_id]['yes']++;
                } else {
                    $counts[$vote->garment_id]['no']++;
                }

                if ($vote->user_id === $viewer->id) {
                    $counts[$vote->garment_id]['mine'] = $vote->value;
                }
            });

        $tallies = [];

        foreach ($counts as $garmentId => $count) {
            $tallies[$garmentId] = new GarmentTally(
                garmentId: $garmentId,
                yes: $count['yes'],
                no: $count['no'],
                mine: $count['mine'],
            );
        }

        return new Tallies($tallies);
    }
}
