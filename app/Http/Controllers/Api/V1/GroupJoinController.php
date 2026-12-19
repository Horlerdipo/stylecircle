<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Groups\JoinGroup;
use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\JoinGroupRequest;
use App\Http\Resources\GroupResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class GroupJoinController extends Controller
{
    public function store(JoinGroupRequest $request, JoinGroup $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $result = $action->handle($user, $request->string('invite_code')->toString());

        return response()->json([
            'data' => [
                'group' => new GroupResource($result['group']->load('owner')),
                'status' => $result['status']->value,
                'joined' => $result['joined'],
            ],
        ], $result['status'] === MemberStatus::Pending ? 202 : 200);
    }
}
