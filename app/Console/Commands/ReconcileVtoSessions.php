<?php

namespace App\Console\Commands;

use App\Actions\Vto\ReconcileVtoSessions as ReconcileVtoSessionsAction;
use Illuminate\Console\Command;

class ReconcileVtoSessions extends Command
{
    protected $signature = 'vto:reconcile';

    protected $description = 'Resume polling for in-flight try-ons and expire stuck sessions.';

    public function handle(ReconcileVtoSessionsAction $action): int
    {
        $action->handle();

        return self::SUCCESS;
    }
}
