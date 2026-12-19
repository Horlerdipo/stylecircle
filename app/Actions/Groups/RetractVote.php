<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\DTOs\Groups\VoteOutcome;
use App\Models\Garment;
use App\Models\Group;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;

final class RetractVote
{
    public function __construct(
        private readonly RecordGroupEvent $recordEvent,
        private readonly BuildTallies $buildTallies,
    ) {}

    public function handle(User $user, Group $group, Garment $garment): VoteOutcome
    {
        return DB::transaction(function () use ($user, $group, $garment) {
            $vote = Vote::query()
                ->where('group_id', $group->id)
                ->where('garment_id', $garment->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $seq = $group->event_seq;

            if ($vote instanceof Vote) {
                $vote->delete();

                $tally = $this->buildTallies->handle($group, $user)->for($garment->id);

                $event = $this->recordEvent->handle($group, new GroupEventData('VoteRetracted', [
                    'garment_id' => $garment->id,
                    'user_id' => $user->id,
                    'tally' => ['yes' => $tally->yes, 'no' => $tally->no],
                ]));
                $seq = $event->seq;
            } else {
                $tally = $this->buildTallies->handle($group, $user)->for($garment->id);
            }

            return new VoteOutcome(null, $tally, $seq);
        });
    }
}
