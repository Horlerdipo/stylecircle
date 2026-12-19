<?php

namespace App\Http\Controllers\Web;

use App\Actions\Groups\BuildGroupSnapshot;
use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Http\Resources\GarmentResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\LookResource;
use App\Http\Resources\MemberResource;
use App\Models\Garment;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GroupPageController extends Controller
{
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Groups/Create', [
            'garments' => GarmentResource::collection(
                Garment::query()->orderByDesc('created_at')->limit(48)->get()
            )->resolve(),
            'hasPhoto' => $user->photos()->active()->exists(),
        ]);
    }

    public function board(Request $request, Group $group, BuildGroupSnapshot $snapshot): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $membership = GroupMember::query()
            ->where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->first();

        if ($membership?->status === MemberStatus::Pending) {
            return redirect()->route('groups.join', ['invite_code' => $group->invite_code]);
        }

        $this->authorize('view', $group);

        $data = $snapshot->handle($group, $user, 50);

        return Inertia::render('Groups/Board', [
            'group' => (new GroupResource($data['group']))->resolve(),
            'members' => MemberResource::collection($data['members'])->resolve(),
            'look' => $data['look'] === null ? null : (new LookResource($data['look']))->resolve(),
            'garments' => GarmentResource::collection(
                $data['look'] === null ? collect() : $data['look']->garments
            )->resolve(),
            'tallies' => $data['tallies'],
            'comments' => CommentResource::collection($data['comments'])->resolve(),
            'last_seq' => $data['last_seq'],
            'canManage' => $user->can('update', $group),
        ]);
    }
}
