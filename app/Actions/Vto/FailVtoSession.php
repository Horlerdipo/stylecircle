<?php

namespace App\Actions\Vto;

use App\Actions\Groups\RecordGroupEvent;
use App\DTOs\Groups\GroupEventData;
use App\Enums\LookStatus;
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

        $this->markLook($session);

        event(new VtoSessionFailed($session));
    }

    private function markLook(VtoSession $session): void
    {
        if ($session->look_id === null) {
            return;
        }

        $look = $session->look;

        if ($look === null) {
            return;
        }

        $look->forceFill(['status' => LookStatus::Failed])->save();

        if ($session->group_id !== null && $session->group !== null) {
            app(RecordGroupEvent::class)->handle($session->group, new GroupEventData('LookFailed', [
                'look_id' => $look->id,
                'version' => $look->version,
                'reason' => $session->error_message,
            ]));
        }
    }
}
