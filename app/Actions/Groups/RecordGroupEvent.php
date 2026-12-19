<?php

namespace App\Actions\Groups;

use App\Models\Group;
use App\Models\GroupEvent;
use Illuminate\Support\Facades\DB;

final class RecordGroupEvent
{
    /**
     * Append-only log shared by every group mutation. Must run inside the
     * caller's transaction so the event and the write commit together.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(Group $group, string $type, array $payload = []): GroupEvent
    {
        return DB::transaction(function () use ($group, $type, $payload) {
            $locked = Group::query()->whereKey($group->getKey())->lockForUpdate()->firstOrFail();
            $seq = $locked->event_seq + 1;

            $locked->forceFill(['event_seq' => $seq])->save();
            $group->setAttribute('event_seq', $seq);

            return GroupEvent::create([
                'group_id' => $locked->id,
                'seq' => $seq,
                'type' => $type,
                'payload' => $payload,
                'created_at' => now(),
            ]);
        });
    }
}
