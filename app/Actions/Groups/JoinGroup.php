<?php

namespace App\Actions\Groups;

use App\Enums\GroupJoinMode;
use App\Enums\GroupStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Exceptions\ApiException;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class JoinGroup
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    /**
     * @return array{group: Group, status: MemberStatus, joined: bool}
     */
    public function handle(User $user, string $inviteCode): array
    {
        return DB::transaction(function () use ($user, $inviteCode) {
            $group = Group::query()
                ->where('invite_code', $inviteCode)
                ->lockForUpdate()
                ->first();

            if (! $group instanceof Group) {
                throw new ApiException('INVALID_INVITE', 'That invite link is not valid.', 404);
            }

            if ($group->status !== GroupStatus::Active) {
                throw new ApiException('GROUP_NOT_ACTIVE', 'This circle is closed.', 409);
            }

            if ($group->expires_at->isPast()) {
                throw new ApiException('GROUP_EXPIRED', 'This circle has expired.', 410);
            }

            $existing = DB::table('group_members')
                ->where('group_id', $group->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing !== null) {
                $status = MemberStatus::from($existing->status);

                if ($status === MemberStatus::Removed) {
                    throw new ApiException('REMOVED_FROM_GROUP', 'You were removed from this circle.', 403);
                }

                return ['group' => $group, 'status' => $status, 'joined' => false];
            }

            $activeCount = DB::table('group_members')
                ->where('group_id', $group->id)
                ->where('status', MemberStatus::Active->value)
                ->count();

            if ($activeCount >= $group->member_cap) {
                throw new ApiException('GROUP_FULL', 'This circle is full.', 409);
            }

            $status = $group->join_mode === GroupJoinMode::Approval
                ? MemberStatus::Pending
                : MemberStatus::Active;

            DB::table('group_members')->insert([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => MemberRole::Member->value,
                'status' => $status->value,
                'joined_at' => $status === MemberStatus::Active ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->recordEvent->handle(
                $group,
                $status === MemberStatus::Active ? 'UserJoinedGroup' : 'JoinRequested',
                [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ],
                ],
            );

            $group->refresh();

            return [
                'group' => $group,
                'status' => $status,
                'joined' => true,
            ];
        });
    }
}
