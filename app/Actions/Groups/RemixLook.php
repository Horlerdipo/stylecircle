<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\DTOs\Groups\RemixLookData;
use App\Exceptions\ApiException;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

final class RemixLook
{
    public function __construct(
        private readonly CreateLookVersion $createLookVersion,
        private readonly RecordGroupEvent $recordEvent,
    ) {}

    public function handle(User $owner, Group $group, RemixLookData $data): Look
    {
        return DB::transaction(function () use ($owner, $group, $data) {
            $locked = Group::query()->whereKey($group->getKey())->lockForUpdate()->firstOrFail();
            $current = $locked->currentLook()->with('garments')->first();

            if (! $current instanceof Look) {
                throw new ApiException('NO_LOOK', 'This circle has no look to remix yet.', 409);
            }

            if ($current->version !== $data->baseVersion) {
                throw new ApiException(
                    'STALE_LOOK',
                    'Someone updated the look. Refresh and try again.',
                    409,
                );
            }

            $kept = [];

            foreach ($current->garments as $garment) {
                $kept[$garment->id] = $garment;
            }

            $added = [];
            $removed = [];

            foreach ($data->remove as $garmentId) {
                if (isset($kept[$garmentId])) {
                    unset($kept[$garmentId]);
                    $removed[] = $garmentId;
                }
            }

            foreach ($data->swap as $swap) {
                $out = $swap['out'];
                $in = $swap['in'];

                if (! isset($kept[$out]) || $out === $in) {
                    throw new ApiException('INVALID_SWAP', 'That swap is not valid for this look.', 422);
                }

                if (isset($kept[$in])) {
                    throw new ApiException('INVALID_SWAP', 'That garment is already in the look.', 422);
                }

                $garment = Garment::query()->find($in);

                if (! $garment instanceof Garment) {
                    throw new ApiException('INVALID_GARMENT', 'That garment does not exist.', 422);
                }

                unset($kept[$out]);
                $kept[$in] = $garment;
                $removed[] = $out;
                $added[] = $in;
            }

            foreach ($data->add as $garmentId) {
                if (isset($kept[$garmentId])) {
                    continue;
                }

                $garment = Garment::query()->find($garmentId);

                if (! $garment instanceof Garment) {
                    throw new ApiException('INVALID_GARMENT', 'That garment does not exist.', 422);
                }

                $kept[$garmentId] = $garment;
                $added[] = $garmentId;
            }

            /** @var EloquentCollection<int, Garment> $garments */
            $garments = new EloquentCollection(array_values($kept));

            $look = $this->createLookVersion->handle(
                $owner,
                $locked,
                $garments,
                $current,
                $data->note,
            );

            $this->recordEvent->handle($locked, new GroupEventData('GarmentRemixed', [
                'look' => [
                    'id' => $look->id,
                    'version' => $look->version,
                    'status' => $look->status->value,
                ],
                'added' => array_values(array_unique($added)),
                'removed' => array_values(array_unique($removed)),
                'by' => $owner->id,
                'note' => $data->note,
            ]));

            return $look;
        });
    }
}
