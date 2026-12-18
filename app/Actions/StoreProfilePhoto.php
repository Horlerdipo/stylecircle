<?php

namespace App\Actions;

use App\Exceptions\ApiException;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Services\Clothsy\ClothsyGateway;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StoreProfilePhoto
{
    public function __construct(private readonly ClothsyGateway $clothsy) {}

    public function handle(User $user, UploadedFile $file): ProfilePhoto
    {
        $binary = $this->normalize($file->getRealPath());
        $sha256 = hash('sha256', $binary);

        $disk = Storage::disk(config('filesystems.private_disk'));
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

    /**
     * Clothsy wants a single-person JPEG or PNG under 4 MB. Normalize to a
     * 1600 px JPEG so orientation, size and format are predictable.
     */
    private function normalize(string $absolutePath): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($absolutePath));

        if ($source === false) {
            throw new ApiException(
                'UNSUPPORTED_IMAGE',
                'Upload a JPEG or PNG photo.',
                422,
            );
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 1600 / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 85);
        $binary = (string) ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($source);

        return $binary;
    }
}
