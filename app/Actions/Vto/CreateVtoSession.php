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
use App\Support\VtoCacheKey;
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
        ?string $clientIdempotencyKey = null,
    ): VtoSession {
        if (! $garment->vto_supported) {
            throw new ApiException('GARMENT_NOT_TRYABLE', 'This garment cannot be tried on.', 422);
        }

        if ($clientIdempotencyKey !== null) {
            $replay = VtoSession::query()
                ->where('requester_id', $requester->id)
                ->where('client_idempotency_key', $clientIdempotencyKey)
                ->first();

            if ($replay instanceof VtoSession) {
                return $replay;
            }
        }

        $cacheKey = $this->cacheKey($photo, $garment);

        $cached = $this->findCached($cacheKey, $kind);

        if ($cached !== null) {
            return $cached;
        }

        // A look needs its own session so completion can mark that exact look
        // ready; only Extract attaches to an in-flight render.
        $inFlight = $kind === VtoKind::Extract
            ? $this->findInFlight($cacheKey, $requester, $kind)
            : null;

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
            'client_idempotency_key' => $clientIdempotencyKey,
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

    public function cacheKey(ProfilePhoto $photo, Garment $garment): string
    {
        return VtoCacheKey::for($photo, $garment);
    }

    public function findCached(string $cacheKey, ?VtoKind $kind = null): ?VtoSession
    {
        return VtoSession::query()
            ->where('cache_key', $cacheKey)
            ->when($kind !== null, fn ($query) => $query->where('kind', $kind?->value))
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
    public function findInFlight(string $cacheKey, User $requester, ?VtoKind $kind = null): ?VtoSession
    {
        if (! Cache::has("vto:lock:{$cacheKey}")) {
            return null;
        }

        return VtoSession::query()
            ->where('cache_key', $cacheKey)
            ->where('requester_id', $requester->id)
            ->when($kind !== null, fn ($query) => $query->where('kind', $kind?->value))
            ->whereIn('status', [
                VtoStatus::Queued->value,
                VtoStatus::Uploading->value,
                VtoStatus::Processing->value,
            ])
            ->latest('created_at')
            ->first();
    }
}
