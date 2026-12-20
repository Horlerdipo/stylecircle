<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Groups\RemixLook;
use App\Actions\Groups\RestoreLook;
use App\DTOs\Groups\RemixLookData;
use App\Http\Controllers\Controller;
use App\Http\Requests\RemixLookRequest;
use App\Http\Resources\LookResource;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookController extends Controller
{
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $looks = $group->looks()
            ->with(['garments', 'vtoSession'])
            ->orderByDesc('version')
            ->limit(20)
            ->get();

        return LookResource::collection($looks)->response();
    }

    public function store(RemixLookRequest $request, Group $group, RemixLook $action): JsonResponse
    {
        $this->authorize('remix', $group);

        /** @var User $user */
        $user = $request->user();

        /** @var array{base_version: int, add?: array<int, string>, remove?: array<int, string>, swap?: array<int, array{out: string, in: string}>, note?: string|null} $data */
        $data = $request->validated();

        $look = $action->handle($user, $group, RemixLookData::fromValidated($data));

        return (new LookResource($look->load(['garments', 'vtoSession'])))
            ->response()
            ->setStatusCode(202);
    }

    public function restore(Request $request, Group $group, Look $look, RestoreLook $action): JsonResponse
    {
        $this->authorize('remix', $group);

        /** @var User $owner */
        $owner = $request->user();

        $restored = $action->handle($owner, $group, $look);

        return (new LookResource($restored->load(['garments', 'vtoSession'])))
            ->response()
            ->setStatusCode(202);
    }
}
