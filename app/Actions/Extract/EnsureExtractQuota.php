<?php

namespace App\Actions\Extract;

use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Models\Group;
use App\Models\User;
use App\Models\VtoSession;
use Illuminate\Support\Carbon;

final class EnsureExtractQuota
{
    public function handle(User $user, Group $group): void
    {
        $active = [
            VtoStatus::Queued->value,
            VtoStatus::Uploading->value,
            VtoStatus::Processing->value,
            VtoStatus::Succeeded->value,
        ];

        $perHour = $this->configInt('stylecircle.extract.per_hour', 3);
        $perGroup = $this->configInt('stylecircle.extract.per_group', 20);

        $recent = VtoSession::query()
            ->where('requester_id', $user->id)
            ->where('kind', VtoKind::Extract->value)
            ->whereIn('status', $active)
            ->where('created_at', '>', now()->subHour());

        if ((clone $recent)->count() >= $perHour) {
            $oldest = (clone $recent)->orderBy('created_at')->value('created_at');
            $retry = 3600;

            if (is_string($oldest)) {
                $retry = (int) max(1, now()->diffInSeconds(Carbon::parse($oldest)->addHour(), false));
            }

            throw new ApiException(
                'EXTRACT_QUOTA',
                'You have reached your try-on limit for this hour.',
                429,
                (int) $retry,
            );
        }

        $groupCount = VtoSession::query()
            ->where('group_id', $group->id)
            ->where('kind', VtoKind::Extract->value)
            ->whereIn('status', $active)
            ->count();

        if ($groupCount >= $perGroup) {
            throw new ApiException(
                'EXTRACT_QUOTA',
                'This circle has used all of its friend try-ons.',
                429,
                3600,
            );
        }
    }

    private function configInt(string $key, int $default): int
    {
        $value = config($key);

        return is_numeric($value) ? (int) $value : $default;
    }
}
