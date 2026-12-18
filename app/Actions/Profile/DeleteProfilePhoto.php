<?php

namespace App\Actions\Profile;

use App\Models\ProfilePhoto;
use App\Models\User;
use App\Support\Disks;

final class DeleteProfilePhoto
{
    public function handle(User $user, ProfilePhoto $photo): void
    {
        if ($photo->user_id !== $user->id) {
            abort(403);
        }

        Disks::privateDisk()->delete($photo->storage_path);

        $photo->forceFill([
            'is_active' => false,
            'clothsy_image_id' => null,
            'clothsy_image_expires_at' => null,
        ])->save();

        $photo->delete();
    }
}
