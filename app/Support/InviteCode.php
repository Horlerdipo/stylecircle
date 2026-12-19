<?php

namespace App\Support;

use App\Models\Group;
use Illuminate\Support\Str;

final class InviteCode
{
    public static function unique(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = Str::random(10);

            if (! Group::query()->where('invite_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Could not allocate an invite code.');
    }
}
