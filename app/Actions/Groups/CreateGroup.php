<?php

namespace App\Actions\Groups;

use App\Actions\Vto\CreateVtoSession;
use App\Enums\GroupJoinMode;
use App\Enums\GroupStatus;
use App\Enums\LookStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\OutcomeDecision;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\Outcome;
use App\Models\User;
use App\Support\InviteCode;
use Illuminate\Support\Facades\DB;

final class CreateGroup
{
    public function __construct(
        private readonly CreateVtoSession $createVtoSession,
        private readonly RecordGroupEvent $recordEvent,
    ) {}

    /**
     * @param  array{
     *     title: string,
     *     description?: string|null,
     *     garment_ids: array<int, string>,
     *     confidence_before?: int|null
     * }  $data
     */
    public function handle(User $owner, array $data): Group
    {
        $garments = Garment::query()
            ->whereIn('id', $data['garment_ids'])
            ->get();

        if ($garments->count() !== count($data['garment_ids'])) {
            throw new ApiException('INVALID_GARMENTS', 'One or more garments do not exist.', 422);
        }

        if ($garments->map(fn (Garment $garment) => $garment->category->value)->duplicates()->isNotEmpty()) {
            throw new ApiException('DUPLICATE_SLOT', 'Pick one garment per category.', 422);
        }

        $hero = $garments->firstWhere('vto_supported', true);

        if (! $hero instanceof Garment) {
            throw new ApiException('NO_TRYABLE_GARMENT', 'Pick at least one garment we can try on.', 422);
        }

        $photo = $owner->photos()->active()->latest('created_at')->first();

        if ($photo === null) {
            throw new ApiException(
                'PROFILE_PHOTO_REQUIRED',
                'Add a profile photo before creating a Style Group.',
                409,
            );
        }

        return DB::transaction(function () use ($owner, $data, $garments, $hero, $photo) {
            $group = Group::create([
                'owner_id' => $owner->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'invite_code' => InviteCode::unique(),
                'join_mode' => GroupJoinMode::Open,
                'status' => GroupStatus::Active,
                'member_cap' => 200,
                'expires_at' => now()->addDays(7),
            ]);

            DB::table('group_members')->insert([
                'group_id' => $group->id,
                'user_id' => $owner->id,
                'role' => MemberRole::Owner->value,
                'status' => MemberStatus::Active->value,
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $look = Look::create([
                'group_id' => $group->id,
                'version' => 1,
                'created_by' => $owner->id,
                'status' => LookStatus::Rendering,
            ]);

            $position = 0;

            foreach ($garments as $garment) {
                $look->garments()->attach($garment->id, [
                    'slot' => $garment->category->value,
                    'position' => $position++,
                ]);
            }

            $group->forceFill(['current_look_id' => $look->id])->save();

            Outcome::create([
                'group_id' => $group->id,
                'decision' => OutcomeDecision::Undecided,
                'confidence_before' => $data['confidence_before'] ?? null,
                'decided_at' => null,
            ]);

            $session = $this->createVtoSession->handle(
                $owner,
                $hero,
                $photo,
                VtoKind::Look,
                $group,
                $look,
                10,
            );

            $look->forceFill(['vto_session_id' => $session->id]);

            if ($session->status === VtoStatus::Succeeded && $session->result_path !== null) {
                $look->forceFill([
                    'status' => LookStatus::Ready,
                    'result_path' => $session->result_path,
                ]);
            }

            $look->save();

            $this->recordEvent->handle($group, 'LookRendering', [
                'look_id' => $look->id,
                'version' => $look->version,
                'status' => $look->status->value,
            ]);

            $group->refresh();

            return $group;
        });
    }
}
