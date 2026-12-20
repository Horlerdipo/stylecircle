<?php

namespace App\Actions\Vto;

use App\Models\VtoSession;
use App\Support\Disks;

final class PurgeExpiredResults
{
    public function handle(): int
    {
        $sessions = VtoSession::query()
            ->whereNotNull('result_path')
            ->where('result_expires_at', '<', now())
            ->get();

        $disk = Disks::privateDisk();

        foreach ($sessions as $session) {
            if ($session->result_path !== null) {
                $disk->delete($session->result_path);
            }

            if ($session->thumbnail_path !== null) {
                $disk->delete($session->thumbnail_path);
            }

            $session->forceFill([
                'result_path' => null,
                'thumbnail_path' => null,
            ])->save();
        }

        return $sessions->count();
    }
}
