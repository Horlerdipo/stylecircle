<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Groups\BuildTallies;
use App\Actions\Groups\CastVote;
use App\Actions\Groups\RetractVote;
use App\DTOs\Groups\CastVoteData;
use App\DTOs\Groups\VoteOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\CastVoteRequest;
use App\Models\Garment;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function index(Request $request, Group $group, BuildTallies $action): JsonResponse
    {
        $this->authorize('view', $group);

        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => $action->handle($group, $user)->toArray(),
        ]);
    }

    public function update(
        CastVoteRequest $request,
        Group $group,
        Garment $garment,
        CastVote $action,
    ): JsonResponse {
        $this->authorize('participate', $group);

        /** @var User $user */
        $user = $request->user();

        $outcome = $action->handle($user, $group, $garment, new CastVoteData($request->integer('value')));

        return $this->respond($garment, $outcome);
    }

    public function destroy(Request $request, Group $group, Garment $garment, RetractVote $action): JsonResponse
    {
        $this->authorize('participate', $group);

        /** @var User $user */
        $user = $request->user();

        return $this->respond($garment, $action->handle($user, $group, $garment));
    }

    private function respond(Garment $garment, VoteOutcome $outcome): JsonResponse
    {
        return response()->json([
            'data' => [
                'garment_id' => $garment->id,
                'value' => $outcome->vote?->value,
                'tally' => [
                    'yes' => $outcome->tally->yes,
                    'no' => $outcome->tally->no,
                    'mine' => $outcome->tally->mine,
                ],
                'seq' => $outcome->seq,
            ],
        ]);
    }
}
