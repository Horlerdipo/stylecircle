<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupSnapshot;
use App\Models\Comment;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class BuildGroupSnapshot
{
    public function __construct(private readonly BuildTallies $buildTallies) {}

    public function handle(Group $group, User $viewer, int $commentLimit = 20): GroupSnapshot
    {
        $group->load([
            'owner',
            'activeMembers',
            'currentLook.garments',
            'currentLook.vtoSession',
            'outcome',
        ]);

        $comments = Comment::query()
            ->with(['user', 'garment'])
            ->where('group_id', $group->id)
            ->latest('created_at')
            ->limit($commentLimit)
            ->get()
            ->reverse()
            ->values();

        /** @var Look|null $look */
        $look = $group->getRelation('currentLook');

        /** @var Collection<int, Garment> $garments */
        $garments = $look === null ? new Collection : $look->garments;

        return new GroupSnapshot(
            group: $group,
            members: $group->activeMembers,
            look: $look,
            garments: $garments,
            tallies: $this->buildTallies->handle($group, $viewer),
            comments: $comments,
            lastSeq: $group->event_seq,
            outcome: $group->outcome()->first(),
        );
    }
}
