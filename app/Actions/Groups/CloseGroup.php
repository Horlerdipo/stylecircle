<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\CloseGroupData;
use App\DTOs\Groups\GroupEventData;
use App\Enums\GroupStatus;
use App\Exceptions\ApiException;
use App\Models\Group;
use App\Models\Outcome;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CloseGroup
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(User $owner, Group $group, CloseGroupData $data): Outcome
    {
        if ($group->status !== GroupStatus::Active) {
            throw new ApiException('GROUP_NOT_ACTIVE', 'This circle is already closed.', 409);
        }

        if ($data->garmentId !== null) {
            $inGroup = DB::table('look_garments')
                ->join('looks', 'looks.id', '=', 'look_garments.look_id')
                ->where('looks.group_id', $group->id)
                ->where('look_garments.garment_id', $data->garmentId)
                ->exists();

            if (! $inGroup) {
                throw new ApiException('GARMENT_NOT_IN_GROUP', 'That garment is not part of this circle.', 422);
            }
        }

        return DB::transaction(function () use ($owner, $group, $data) {
            $locked = Group::query()->whereKey($group->getKey())->lockForUpdate()->firstOrFail();

            $outcome = Outcome::query()->firstOrNew(['group_id' => $locked->id]);
            $outcome->fill([
                'decision' => $data->decision,
                'garment_id' => $data->garmentId,
                'confidence_after' => $data->confidenceAfter,
                'decided_at' => now(),
            ])->save();

            $locked->forceFill(['status' => GroupStatus::Closed])->save();

            $this->recordEvent->handle($locked, new GroupEventData('GroupClosed', [
                'decision' => $data->decision->value,
                'garment_id' => $data->garmentId,
                'confidence_after' => $data->confidenceAfter,
                'by' => $owner->id,
            ]));

            return $outcome->refresh();
        });
    }
}
