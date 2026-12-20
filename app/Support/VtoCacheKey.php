<?php

namespace App\Support;

use App\Models\Garment;
use App\Models\ProfilePhoto;

final class VtoCacheKey
{
    public static function for(ProfilePhoto $photo, Garment $garment): string
    {
        return hash('sha256', $photo->sha256.$garment->image_sha256.$garment->title);
    }
}
