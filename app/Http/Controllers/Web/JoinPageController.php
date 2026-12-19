<?php

namespace App\Http\Controllers\Web;

use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JoinPageController extends Controller
{
    public function show(Request $request, string $inviteCode): Response|RedirectResponse
    {
        $group = Group::query()->where('invite_code', $inviteCode)->with('owner')->first();

        /** @var User|null $user */
        $user = $request->user();
        $membership = null;

        if ($group !== null && $user !== null) {
            $membership = GroupMember::query()
                ->where('group_id', $group->id)
                ->where('user_id', $user->id)
                ->value('status');

            if ($membership === MemberStatus::Active->value) {
                return redirect()->route('groups.board', ['group' => $group->id]);
            }
        }

        return Inertia::render('Groups/Join', [
            'inviteCode' => $inviteCode,
            'membership' => $membership,
            'group' => $group === null ? null : [
                'id' => $group->id,
                'title' => $group->title,
                'description' => $group->description,
                'owner_name' => $group->owner->name,
                'member_count' => GroupMember::query()
                    ->where('group_id', $group->id)
                    ->where('status', MemberStatus::Active->value)
                    ->count(),
                'join_mode' => $group->join_mode->value,
                'status' => $group->status->value,
                'expires_at' => $group->expires_at->toIso8601String(),
            ],
        ]);
    }
}
