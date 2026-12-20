<?php

namespace App\Http\Controllers\Web;

use App\Actions\Groups\BuildGroupSnapshot;
use App\Enums\MemberStatus;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Http\Resources\GarmentResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\LookResource;
use App\Http\Resources\MemberResource;
use App\Http\Resources\OutcomeResource;
use App\Models\Garment;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Models\VtoSession;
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

        $snapshotData = $snapshot->handle($group, $user, 50);

        $extracts = VtoSession::query()
            ->with('garment')
            ->where('requester_id', $user->id)
            ->where('group_id', $group->id)
            ->where('kind', VtoKind::Extract->value)
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(fn (VtoSession $session) => [
                'id' => $session->id,
                'status' => $session->status->value,
                'garment_id' => $session->garment_id,
                'garment_title' => $session->garment->title,
                'image_url' => $session->status === VtoStatus::Succeeded
                    ? VtoSession::signedImageUrl($session)
                    : null,
                'is_shared' => $session->shared_to_group_at !== null,
            ])
            ->values();

        return Inertia::render('Groups/Board', [
            'group' => (new GroupResource($snapshotData->group))->resolve(),
            'members' => MemberResource::collection($snapshotData->members)->resolve(),
            'look' => $snapshotData->look === null ? null : (new LookResource($snapshotData->look))->resolve(),
            'garments' => GarmentResource::collection($snapshotData->garments)->resolve(),
            'tallies' => $snapshotData->tallies->toArray(),
            'comments' => CommentResource::collection($snapshotData->comments)->resolve(),
            'last_seq' => $snapshotData->lastSeq,
            'canManage' => $user->can('update', $group),
            'hasPhoto' => $user->photos()->active()->exists(),
            'extracts' => $extracts,
            'catalog' => GarmentResource::collection(
                Garment::query()->orderByDesc('created_at')->limit(48)->get()
            )->resolve(),
            'looks' => LookResource::collection(
                $group->looks()->with(['garments', 'vtoSession'])->orderByDesc('version')->limit(20)->get()
            )->resolve(),
            'outcome' => $snapshotData->outcome === null
                ? null
                : (new OutcomeResource($snapshotData->outcome))->resolve(),
            'canClose' => $user->can('close', $group),
            'pendingMembers' => $group->isOwnedBy($user)
                ? GroupMember::query()
                    ->with('user')
                    ->where('group_id', $group->id)
                    ->where('status', 'pending')
                    ->get()
                    ->map(fn (GroupMember $member) => [
                        'id' => $member->user_id,
                        'name' => $member->user->name,
                    ])
                    ->values()
                    ->all()
                : [],
        ]);
    }

    public function outcome(Request $request, Group $group): Response
    {
        /** @var User $user */
        $user = $request->user();

        $this->authorize('view', $group);

        $outcome = $group->outcome()->first();
        $look = $group->currentLook()->with('garments')->first();

        return Inertia::render('Groups/Outcome', [
            'group' => (new GroupResource($group->load('owner')))->resolve(),
            'outcome' => $outcome === null ? null : (new OutcomeResource($outcome))->resolve(),
            'garments' => GarmentResource::collection(
                $look === null ? collect() : $look->garments
            )->resolve(),
            'canClose' => $user->can('close', $group),
        ]);
    }
}
