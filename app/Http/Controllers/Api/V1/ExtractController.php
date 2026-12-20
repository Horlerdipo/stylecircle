<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Extract\ExtractGarment;
use App\DTOs\Extract\ExtractGarmentData;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\VtoSessionResource;
use App\Models\Garment;
use App\Models\Group;
use App\Models\User;
use App\Models\VtoSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExtractController extends Controller
{
    public function store(
        Request $request,
        Group $group,
        Garment $garment,
        ExtractGarment $action,
    ): JsonResponse {
        $this->authorize('participate', $group);

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'source_look_id' => ['nullable', 'string', 'exists:looks,id'],
        ]);

        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || trim($key) === '') {
            throw new ApiException('IDEMPOTENCY_KEY_REQUIRED', 'This endpoint requires an Idempotency-Key header.', 400);
        }

        $sourceLookId = $validated['source_look_id'] ?? null;

        $result = $action->handle($user, $group, $garment, new ExtractGarmentData(
            sourceLookId: is_string($sourceLookId) ? $sourceLookId : null,
            idempotencyKey: $key,
        ));

        $status = $result->session->status === VtoStatus::Succeeded ? 200 : 202;

        return (new VtoSessionResource($result->session->loadMissing('garment')))
            ->response()
            ->setStatusCode($status);
    }

    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        /** @var User $user */
        $user = $request->user();

        $sessions = VtoSession::query()
            ->with('garment')
            ->where('requester_id', $user->id)
            ->where('group_id', $group->id)
            ->where('kind', VtoKind::Extract->value)
            ->latest('created_at')
            ->limit(20)
            ->get();

        return VtoSessionResource::collection($sessions)->response();
    }
}
