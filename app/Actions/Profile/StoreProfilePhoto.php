<?php

namespace App\Actions\Profile;

use App\Models\ProfilePhoto;
use App\Models\User;
use App\Services\Clothsy\ClothsyGateway;
use App\Services\Images\ImageNormalizer;
use App\Support\Disks;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

final class StoreProfilePhoto
{
    public function __construct(
        private readonly ClothsyGateway $clothsy,
        private readonly ImageNormalizer $images,
    ) {}

    public function handle(User $user, UploadedFile $file): ProfilePhoto
    {
        $binary = $this->images->toJpeg($file->getRealPath());
        $sha256 = hash('sha256', $binary);

        $disk = Disks::privateDisk();
        $path = 'photos/'.$user->id.'/'.Str::ulid().'.jpg';
        $disk->put($path, $binary, ['visibility' => 'private']);

        $user->photos()->where('is_active', true)->update(['is_active' => false]);

        /** @var ProfilePhoto $photo */
        $photo = $user->photos()->create([
            'storage_path' => $path,
            'sha256' => $sha256,
            'consent_at' => now(),
            'is_active' => true,
        ]);

        $this->cacheClothsyImage($photo, $binary);

        if ($user->adult_confirmed_at === null) {
            $user->forceFill(['adult_confirmed_at' => now()])->save();
        }

        return $photo->refresh();
    }

    /**
     * Pre-upload at save time, not at Extract time: it is free and removes a
     * round trip from the user's first try-on.
     */
    private function cacheClothsyImage(ProfilePhoto $photo, string $binary): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'sc-photo-');

        try {
            file_put_contents($temporary, $binary);

            $upload = $this->clothsy->upload($temporary);

            $photo->forceFill([
                'clothsy_image_id' => $upload['id'],
                'clothsy_image_expires_at' => isset($upload['expiresAt'])
                    ? Carbon::parse($upload['expiresAt'])
                    : now()->addDay(),
            ])->save();
        } catch (Throwable $e) {
            // A failed pre-upload must not block saving the photo; the VTO job
            // re-uploads on demand.
            report($e);
        } finally {
            @unlink($temporary);
        }
    }
}
