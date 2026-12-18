<?php

namespace App\Actions\Vto;

use App\Enums\VtoStatus;
use App\Jobs\PollVtoTryOn;
use App\Jobs\StartVtoTryOn;
use App\Models\VtoSession;

final class ReconcileVtoSessions
{
    public function __construct(private readonly FailVtoSession $fail) {}

    public function handle(): void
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
                $this->fail->handle($session, 'TIMEOUT', 'The try-on expired before it finished.');
            });
    }
}
