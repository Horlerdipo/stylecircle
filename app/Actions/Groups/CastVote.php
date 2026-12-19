<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\CastVoteData;
use App\DTOs\Groups\GroupEventData;
use App\DTOs\Groups\VoteOutcome;
use App\Enums\GroupStatus;
use App\Exceptions\ApiException;
use App\Models\Garment;
use App\Models\Group;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;

final class CastVote
{
    public function __construct(
        private readonly RecordGroupEvent $recordEvent,
        private readonly BuildTallies $buildTallies,
    ) {}

    public function handle(User $user, Group $group, Garment $garment, CastVoteData $data): VoteOutcome
    {
        if (! $data->isValid()) {
            throw new ApiException('INVALID_VOTE', 'Votes must be yes (1) or no (-1).', 422);
        }

        if ($group->status !== GroupStatus::Active) {
            throw new ApiException('GROUP_NOT_ACTIVE', 'This circle is closed.', 409);
        }

        $inGroup = DB::table('look_garments')
            ->join('looks', 'looks.id', '=', 'look_garments.look_id')
            ->where('looks.group_id', $group->id)
            ->where('look_garments.garment_id', $garment->id)
            ->exists();

        if (! $inGroup) {
            throw new ApiException('GARMENT_NOT_IN_GROUP', 'That garment is not part of this circle.', 422);
        }

        return DB::transaction(function () use ($user, $group, $garment, $data) {
            $vote = Vote::query()
                ->where('group_id', $group->id)
                ->where('garment_id', $garment->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $changed = false;

            if ($vote instanceof Vote) {
                if ($vote->value !== $data->value) {
                    $vote->forceFill([
                        'value' => $data->value,
                        'look_id' => $group->current_look_id,
                    ])->save();
                    $changed = true;
                }
            } else {
                /** @var Vote $vote */
                $vote = Vote::create([
                    'group_id' => $group->id,
                    'garment_id' => $garment->id,
                    'user_id' => $user->id,
                    'look_id' => $group->current_look_id,
                    'value' => $data->value,
                ]);
                $changed = true;
            }

            $tally = $this->buildTallies->handle($group, $user)->for($garment->id);
            $seq = $group->event_seq;

            if ($changed) {
                $event = $this->recordEvent->handle($group, new GroupEventData('VoteCast', [
                    'garment_id' => $garment->id,
                    'user_id' => $user->id,
                    'value' => $data->value,
                    'tally' => ['yes' => $tally->yes, 'no' => $tally->no],
                ]));
                $seq = $event->seq;
            }

            return new VoteOutcome($vote, $tally, $seq);
        });
    }
}
