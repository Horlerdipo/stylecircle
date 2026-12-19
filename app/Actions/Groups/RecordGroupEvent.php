<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\Models\Group;
use App\Models\GroupEvent;
use Illuminate\Support\Facades\DB;

final class RecordGroupEvent
{
    /**
     * Append-only log shared by every group mutation. Must run inside the
     * caller's transaction so the event and the write commit together.
     */
    public function handle(Group $group, GroupEventData $event): GroupEvent
    {
        return DB::transaction(function () use ($group, $event) {
            $locked = Group::query()->whereKey($group->getKey())->lockForUpdate()->firstOrFail();
            $seq = $locked->event_seq + 1;

            $locked->forceFill(['event_seq' => $seq])->save();
            $group->setAttribute('event_seq', $seq);

            return GroupEvent::create([
                'group_id' => $locked->id,
                'seq' => $seq,
                'type' => $event->type,
                'payload' => $event->payload,
                'created_at' => now(),
            ]);
        });
    }
}
