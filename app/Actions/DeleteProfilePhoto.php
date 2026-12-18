<?php

namespace App\Actions;

use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class DeleteProfilePhoto
{
    public function handle(User $user, ProfilePhoto $photo): void
    {
        if ($photo->user_id !== $user->id) {
            abort(403);
        }

        Storage::disk(config('filesystems.private_disk'))->delete($photo->storage_path);

        $photo->forceFill([
            'is_active' => false,
            'clothsy_image_id' => null,
            'clothsy_image_expires_at' => null,
        ])->save();

        $photo->delete();
    }
}
