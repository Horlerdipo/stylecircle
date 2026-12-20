<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Groups\ApproveMember;
use App\Actions\Groups\BuildGroupSnapshot;
use App\Actions\Groups\CloseGroup;
use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\RejectMember;
use App\Actions\Groups\RemoveGroupMember;
use App\Actions\Groups\RotateInviteCode;
use App\Actions\Groups\UpdateGroup;
use App\DTOs\Groups\CloseGroupData;
use App\DTOs\Groups\CreateGroupData;
use App\DTOs\Groups\UpdateGroupData;
use App\Http\Controllers\Controller;
use App\Http\Requests\CloseGroupRequest;
use App\Http\Requests\StoreGroupRequest;
use App\Http\Requests\UpdateGroupRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\GarmentResource;
use App\Http\Resources\GroupEventResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\LookResource;
use App\Http\Resources\MemberResource;
use App\Http\Resources\OutcomeResource;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GroupController extends Controller
{
    public function store(StoreGroupRequest $request, CreateGroup $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{title: string, description?: string|null, garment_ids: array<int, string>, confidence_before?: int|null} $data */
        $data = $request->validated();

        $group = $action->handle($user, CreateGroupData::fromValidated($data));
        $look = $group->currentLook?->load('vtoSession', 'garments');

        return response()->json([
            'data' => [
                'id' => $group->id,
                'invite_code' => $group->invite_code,
                'invite_url' => route('groups.join', ['invite_code' => $group->invite_code]),
                'event_seq' => $group->event_seq,
                'look' => $look === null ? null : new LookResource($look),
            ],
        ], 201);
    }

    public function show(Request $request, Group $group, BuildGroupSnapshot $snapshot): JsonResponse
    {
        $this->authorize('view', $group);

        /** @var User $user */
        $user = $request->user();

        $etag = '"'.md5($group->id.':'.$group->event_seq.':'.$user->id).'"';

        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304);
        }

        $snapshotData = $snapshot->handle($group, $user);

        return response()->json([
            'data' => [
                'group' => new GroupResource($snapshotData->group),
                'members' => MemberResource::collection($snapshotData->members),
                'look' => $snapshotData->look === null ? null : new LookResource($snapshotData->look),
                'garments' => GarmentResource::collection($snapshotData->garments),
                'tallies' => $snapshotData->tallies->toArray(),
                'comments' => CommentResource::collection($snapshotData->comments),
                'outcome' => $snapshotData->outcome === null
                    ? null
                    : new OutcomeResource($snapshotData->outcome),
                'last_seq' => $snapshotData->lastSeq,
            ],
        ], 200, ['ETag' => $etag]);
    }

    public function events(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $after = (int) $request->query('after_seq', 0);

        $events = $group->events()
            ->where('seq', '>', $after)
            ->orderBy('seq')
            ->limit(200)
            ->get();

        return GroupEventResource::collection($events)->response();
    }

    public function update(UpdateGroupRequest $request, Group $group, UpdateGroup $action): GroupResource
    {
        $this->authorize('update', $group);

        /** @var array{title?: string, description?: string|null, join_mode?: string, expires_at?: string} $data */
        $data = $request->validated();

        return new GroupResource(
            $action->handle($group, UpdateGroupData::fromValidated($data))->load('owner')
        );
    }

    public function rotateInvite(Group $group, RotateInviteCode $action): GroupResource
    {
        $this->authorize('invite', $group);

        return new GroupResource($action->handle($group)->load('owner'));
    }

    public function destroyMember(Group $group, User $user, RemoveGroupMember $action): Response
    {
        $this->authorize('removeMember', $group);

        $action->handle($group, $user);

        return response()->noContent();
    }

    public function approveMember(Group $group, User $user, ApproveMember $action): Response
    {
        $this->authorize('removeMember', $group);

        $action->handle($group, $user);

        return response()->noContent();
    }

    public function rejectMember(Group $group, User $user, RejectMember $action): Response
    {
        $this->authorize('removeMember', $group);

        $action->handle($group, $user);

        return response()->noContent();
    }

    public function close(CloseGroupRequest $request, Group $group, CloseGroup $action): JsonResponse
    {
        $this->authorize('close', $group);

        /** @var User $user */
        $user = $request->user();

        /** @var array{decision: string, garment_id?: string|null, confidence_after?: int|null} $data */
        $data = $request->validated();

        $outcome = $action->handle($user, $group, CloseGroupData::fromValidated($data));

        return (new OutcomeResource($outcome))->response();
    }
}
