<?php

namespace App\Actions\Vto;

use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Jobs\StartVtoTryOn;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Models\VtoSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class CreateVtoSession
{
    public function handle(
        User $requester,
        Garment $garment,
        ProfilePhoto $photo,
        VtoKind $kind,
        ?Group $group = null,
        ?Look $look = null,
        int $priority = 5,
    ): VtoSession {
        if (! $garment->vto_supported) {
            throw new ApiException('GARMENT_NOT_TRYABLE', 'This garment cannot be tried on.', 422);
        }

        $cacheKey = hash('sha256', $photo->sha256.$garment->image_sha256.$garment->title);

        $cached = $this->cachedSession($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $inFlight = $this->inFlightSession($cacheKey, $requester);

        if ($inFlight !== null) {
            return $inFlight;
        }

        $session = new VtoSession([
            'kind' => $kind,
            'requester_id' => $requester->id,
            'group_id' => $group?->id,
            'look_id' => $look?->id,
            'garment_id' => $garment->id,
            'profile_photo_id' => $photo->id,
            'cache_key' => $cacheKey,
            'status' => VtoStatus::Queued,
            'priority' => $priority,
            'queued_at' => now(),
        ]);

        $session->id = (string) Str::ulid();
        $session->idempotency_key = "sc-{$session->id}-1";
        $session->save();

        Cache::add("vto:lock:{$cacheKey}", $session->id, now()->addMinutes(5));

        StartVtoTryOn::dispatch($session->id)->onQueue($priority >= 10 ? 'vto-high' : 'vto');

        return $session;
    }

    private function cachedSession(string $cacheKey): ?VtoSession
    {
        return VtoSession::query()
            ->where('cache_key', $cacheKey)
            ->where('status', VtoStatus::Succeeded->value)
            ->where(function ($query) {
                $query->whereNull('result_expires_at')
                    ->orWhere('result_expires_at', '>', now());
            })
            ->latest('completed_at')
            ->first();
    }

    /**
     * Same person, same garment, already rendering: attach instead of paying
     * for a second render.
     */
    private function inFlightSession(string $cacheKey, User $requester): ?VtoSession
    {
        if (! Cache::has("vto:lock:{$cacheKey}")) {
            return null;
        }

        return VtoSession::query()
            ->where('cache_key', $cacheKey)
            ->where('requester_id', $requester->id)
            ->whereIn('status', [
                VtoStatus::Queued->value,
                VtoStatus::Uploading->value,
                VtoStatus::Processing->value,
            ])
            ->latest('created_at')
            ->first();
    }
}
