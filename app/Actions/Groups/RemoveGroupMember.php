<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\Enums\MemberStatus;
use App\Exceptions\ApiException;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RemoveGroupMember
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(Group $group, User $member): void
    {
        if ($group->owner_id === $member->id) {
            throw new ApiException('CANNOT_REMOVE_OWNER', 'The owner cannot be removed.', 422);
        }

        $updated = DB::table('group_members')
            ->where('group_id', $group->id)
            ->where('user_id', $member->id)
            ->where('status', '!=', MemberStatus::Removed->value)
            ->update([
                'status' => MemberStatus::Removed->value,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            throw new ApiException('MEMBER_NOT_FOUND', 'That person is not in this circle.', 404);
        }

        $this->recordEvent->handle($group, new GroupEventData('UserLeftGroup', [
            'user_id' => $member->id,
        ]));
    }
}
