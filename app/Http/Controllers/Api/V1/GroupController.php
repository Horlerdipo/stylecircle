<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Groups\BuildGroupSnapshot;
use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\RemoveGroupMember;
use App\Actions\Groups\RotateInviteCode;
use App\Actions\Groups\UpdateGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGroupRequest;
use App\Http\Requests\UpdateGroupRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\GarmentResource;
use App\Http\Resources\GroupEventResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\LookResource;
use App\Http\Resources\MemberResource;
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

        $group = $action->handle($user, $data);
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

        $data = $snapshot->handle($group, $user);
        $look = $data['look'];

        return response()->json([
            'data' => [
                'group' => new GroupResource($data['group']),
                'members' => MemberResource::collection($data['members']),
                'look' => $look === null ? null : new LookResource($look),
                'garments' => GarmentResource::collection(
                    $look === null ? collect() : $look->garments
                ),
                'tallies' => $data['tallies'],
                'comments' => CommentResource::collection($data['comments']),
                'last_seq' => $data['last_seq'],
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

        return new GroupResource($action->handle($group, $request->validated())->load('owner'));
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
}
