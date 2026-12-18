<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

final class Disks
{
    public static function private(): string
    {
        return self::resolve('filesystems.private_disk', 'local');
    }

    public static function public(): string
    {
        return self::resolve('filesystems.public_disk', 'public');
    }

    private static function resolve(string $key, string $fallback): string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : $fallback;
    }

    public static function privateDisk(): Filesystem
    {
        return Storage::disk(self::private());
    }

    public static function publicDisk(): Filesystem
    {
        return Storage::disk(self::public());
    }
}
