<?php

namespace App\Actions\Extract;

use App\Actions\Vto\CreateVtoSession;
use App\DTOs\Extract\ExtractGarmentData;
use App\DTOs\Extract\ExtractResult;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use App\Models\VtoSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class ExtractGarment
{
    public function __construct(
        private readonly CreateVtoSession $createVtoSession,
        private readonly EnsureExtractQuota $quota,
    ) {}

    public function handle(
        User $user,
        Group $group,
        Garment $garment,
        ExtractGarmentData $data,
    ): ExtractResult {
        $replay = VtoSession::query()
            ->where('requester_id', $user->id)
            ->where('client_idempotency_key', $data->idempotencyKey)
            ->first();

        if ($replay instanceof VtoSession) {
            return new ExtractResult($replay, true);
        }

        if (Cache::get('vto:paused')) {
            throw new ApiException('VTO_PAUSED', 'Live try-ons are paused right now.', 503);
        }

        if (! $garment->vto_supported) {
            throw new ApiException('GARMENT_NOT_TRYABLE', 'This garment cannot be tried on.', 422);
        }

        $inGroup = DB::table('look_garments')
            ->join('looks', 'looks.id', '=', 'look_garments.look_id')
            ->where('looks.group_id', $group->id)
            ->where('look_garments.garment_id', $garment->id)
            ->exists();

        if (! $inGroup) {
            throw new ApiException('GARMENT_NOT_IN_GROUP', 'That garment is not part of this circle.', 422);
        }

        $sourceLook = null;

        if ($data->sourceLookId !== null) {
            $sourceLook = Look::query()
                ->where('group_id', $group->id)
                ->whereKey($data->sourceLookId)
                ->first();

            if (! $sourceLook instanceof Look
                || ! $sourceLook->garments()->whereKey($garment->id)->exists()) {
                throw new ApiException('INVALID_SOURCE_LOOK', 'That look does not contain this garment.', 422);
            }
        }

        $photo = $user->photos()->active()->latest('created_at')->first();

        if ($photo === null) {
            throw new ApiException(
                'PROFILE_PHOTO_REQUIRED',
                'Add a profile photo before trying a garment on yourself.',
                409,
            );
        }

        $cacheKey = $this->createVtoSession->cacheKey($photo, $garment);

        $cached = $this->createVtoSession->findCached($cacheKey, VtoKind::Extract);

        if ($cached !== null) {
            return new ExtractResult($cached, true);
        }

        $inFlight = $this->createVtoSession->findInFlight($cacheKey, $user, VtoKind::Extract);

        if ($inFlight instanceof VtoSession) {
            return new ExtractResult($inFlight, false);
        }

        $this->quota->handle($user, $group);

        $session = $this->createVtoSession->handle(
            $user,
            $garment,
            $photo,
            VtoKind::Extract,
            $group,
            $sourceLook ?? $group->currentLook()->first(),
            5,
            $data->idempotencyKey,
        );

        return new ExtractResult($session, $session->status === VtoStatus::Succeeded);
    }
}
