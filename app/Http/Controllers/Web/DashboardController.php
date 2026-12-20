<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\User;
use App\Models\VtoSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $groups = $user->activeGroups()
            ->withCount('activeMembers')
            ->orderByDesc('groups.updated_at')
            ->get()
            ->map(function (Group $group) {
                $look = $group->currentLook()->first();
                $session = $look?->vtoSession()->first();

                return [
                    'id' => $group->id,
                    'title' => $group->title,
                    'invite_url' => route('groups.join', ['invite_code' => $group->invite_code]),
                    'member_count' => (int) $group->active_members_count,
                    'look_status' => $look?->status->value,
                    'image_url' => $session instanceof VtoSession
                        ? VtoSession::signedImageUrl($session)
                        : null,
                ];
            })
            ->values();

        return Inertia::render('Dashboard', [
            'groups' => $groups,
            'hasPhoto' => $user->photos()->active()->exists(),
        ]);
    }
}
