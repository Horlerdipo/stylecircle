<?php

namespace App\Console\Commands;

use App\Enums\VtoStatus;
use App\Events\VtoSessionFailed;
use App\Jobs\PollVtoTryOn;
use App\Jobs\StartVtoTryOn;
use App\Models\VtoSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ReconcileVtoSessions extends Command
{
    protected $signature = 'vto:reconcile';

    protected $description = 'Resume polling for in-flight try-ons and expire stuck sessions.';

    public function handle(): int
    {
        VtoSession::query()
            ->where('status', VtoStatus::Processing->value)
            ->where('updated_at', '<', now()->subMinute())
            ->each(function (VtoSession $session) {
                if ($session->clothsy_tryon_id === null) {
                    StartVtoTryOn::dispatch($session->id)->onQueue('vto');

                    return;
                }

                PollVtoTryOn::dispatch($session->id)->onQueue('vto');
            });

        VtoSession::query()
            ->whereIn('status', [VtoStatus::Queued->value, VtoStatus::Processing->value])
            ->where('created_at', '<', now()->subMinutes(10))
            ->each(function (VtoSession $session) {
                $session->forceFill([
                    'status' => VtoStatus::Failed,
                    'error_code' => 'TIMEOUT',
                    'error_message' => 'The try-on expired before it finished.',
                    'completed_at' => now(),
                ])->save();

                Cache::forget('vto:lock:'.$session->cache_key);

                event(new VtoSessionFailed($session));
            });

        return self::SUCCESS;
    }
}
