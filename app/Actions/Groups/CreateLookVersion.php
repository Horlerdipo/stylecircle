<?php

namespace App\Actions\Groups;

use App\Actions\Vto\CreateVtoSession;
use App\Enums\LookStatus;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Models\Garment;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class CreateLookVersion
{
    public function __construct(private readonly CreateVtoSession $createVtoSession) {}

    /**
     * Appends a new immutable look version, points the group at it and queues
     * the render. Call inside a transaction with the group row locked; callers
     * record the matching group event themselves.
     *
     * @param  Collection<int, Garment>  $garments
     */
    public function handle(
        User $owner,
        Group $group,
        Collection $garments,
        ?Look $parent,
        ?string $note,
    ): Look {
        if ($garments->isEmpty() || $garments->count() > 6) {
            throw new ApiException('INVALID_LOOK', 'A look needs between 1 and 6 garments.', 422);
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
            throw new ApiException('PROFILE_PHOTO_REQUIRED', 'Add a profile photo before remixing.', 409);
        }

        $version = $parent === null ? 1 : $parent->version + 1;

        $look = Look::create([
            'group_id' => $group->id,
            'version' => $version,
            'parent_look_id' => $parent?->id,
            'created_by' => $owner->id,
            'note' => $note,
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

        return $look->refresh();
    }
}
