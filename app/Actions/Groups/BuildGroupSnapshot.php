<?php

namespace App\Actions\Groups;

use App\Models\Comment;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Collection;

final class BuildGroupSnapshot
{
    /**
     * @return array{
     *     group: Group,
     *     members: Collection<int, User>,
     *     look: Look|null,
     *     tallies: array<string, array{yes: int, no: int, mine: int|null}>,
     *     comments: Collection<int, Comment>,
     *     last_seq: int
     * }
     */
    public function handle(Group $group, User $viewer, int $commentLimit = 20): array
    {
        $group->load([
            'owner',
            'activeMembers',
            'currentLook.garments',
            'currentLook.vtoSession',
        ]);

        $tallies = [];

        Vote::query()
            ->where('group_id', $group->id)
            ->get(['garment_id', 'user_id', 'value'])
            ->each(function (Vote $vote) use (&$tallies, $viewer) {
                $garmentId = $vote->garment_id;
                $tallies[$garmentId] ??= ['yes' => 0, 'no' => 0, 'mine' => null];

                if ($vote->value === 1) {
                    $tallies[$garmentId]['yes']++;
                } else {
                    $tallies[$garmentId]['no']++;
                }

                if ($vote->user_id === $viewer->id) {
                    $tallies[$garmentId]['mine'] = $vote->value;
                }
            });

        $comments = Comment::query()
            ->with('user')
            ->where('group_id', $group->id)
            ->latest('created_at')
            ->limit($commentLimit)
            ->get()
            ->reverse()
            ->values();

        return [
            'group' => $group,
            'members' => $group->activeMembers,
            'look' => $group->currentLook,
            'tallies' => $tallies,
            'comments' => $comments,
            'last_seq' => $group->event_seq,
        ];
    }
}
