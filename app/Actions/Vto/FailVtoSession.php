<?php

namespace App\Actions\Vto;

use App\Enums\VtoStatus;
use App\Events\VtoSessionFailed;
use App\Models\VtoSession;
use Illuminate\Support\Facades\Cache;

final class FailVtoSession
{
    public function handle(VtoSession $session, string $code, string $message): void
    {
        if ($session->isFinished()) {
            return;
        }

        $session->forceFill([
            'status' => VtoStatus::Failed,
            'error_code' => $code,
            'error_message' => $message,
            'completed_at' => now(),
        ])->save();

        Cache::forget('vto:lock:'.$session->cache_key);

        event(new VtoSessionFailed($session));
    }
}
