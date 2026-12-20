<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\Exceptions\ApiException;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RestoreLook
{
    public function __construct(
        private readonly CreateLookVersion $createLookVersion,
        private readonly RecordGroupEvent $recordEvent,
    ) {}

    public function handle(User $owner, Group $group, Look $source): Look
    {
        if ($source->group_id !== $group->id) {
            throw new ApiException('LOOK_NOT_FOUND', 'That look is not part of this circle.', 404);
        }

        return DB::transaction(function () use ($owner, $group, $source) {
            $locked = Group::query()->whereKey($group->getKey())->lockForUpdate()->firstOrFail();
            $current = $locked->currentLook()->first();

            if ($current instanceof Look && $current->version === $source->version) {
                return $current;
            }

            $source->load('garments');

            $look = $this->createLookVersion->handle(
                $owner,
                $locked,
                $source->garments,
                $current instanceof Look ? $current : null,
                'Restored v'.$source->version,
            );

            $this->recordEvent->handle($locked, new GroupEventData('LookRestored', [
                'look' => [
                    'id' => $look->id,
                    'version' => $look->version,
                    'status' => $look->status->value,
                ],
                'restored_from' => [
                    'id' => $source->id,
                    'version' => $source->version,
                ],
                'by' => $owner->id,
            ]));

            return $look;
        });
    }
}
