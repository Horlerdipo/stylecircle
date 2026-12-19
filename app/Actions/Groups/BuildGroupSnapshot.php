<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GarmentTally;
use App\DTOs\Groups\GroupSnapshot;
use App\Models\Comment;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Collection;

final class BuildGroupSnapshot
{
    public function handle(Group $group, User $viewer, int $commentLimit = 20): GroupSnapshot
    {
        $group->load([
            'owner',
            'activeMembers',
            'currentLook.garments',
            'currentLook.vtoSession',
        ]);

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

        $comments = Comment::query()
            ->with('user')
            ->where('group_id', $group->id)
            ->latest('created_at')
            ->limit($commentLimit)
            ->get()
            ->reverse()
            ->values();

        /** @var Look|null $look */
        $look = $group->currentLook()->first();

        /** @var Collection<int, Garment> $garments */
        $garments = $look === null ? new Collection : $look->garments;

        return new GroupSnapshot(
            group: $group,
            members: $group->activeMembers,
            look: $look,
            garments: $garments,
            tallies: $tallies,
            comments: $comments,
            lastSeq: $group->event_seq,
        );
    }
}
