<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\Enums\MemberStatus;
use App\Exceptions\ApiException;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ApproveMember
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(Group $group, User $member): void
    {
        $updated = DB::table('group_members')
            ->where('group_id', $group->id)
            ->where('user_id', $member->id)
            ->where('status', MemberStatus::Pending->value)
            ->update([
                'status' => MemberStatus::Active->value,
                'joined_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            throw new ApiException('NO_JOIN_REQUEST', 'That person has no pending request.', 404);
        }

        $this->recordEvent->handle($group, new GroupEventData('UserJoinedGroup', [
            'user' => [
                'id' => $member->id,
                'name' => $member->name,
            ],
        ]));
    }
}
