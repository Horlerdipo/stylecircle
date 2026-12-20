<?php

namespace App\Console\Commands;

use App\Actions\Vto\PurgeExpiredResults;
use Illuminate\Console\Command;

class PurgeVtoResultsCommand extends Command
{
    protected $signature = 'vto:purge-results';

    protected $description = 'Delete try-on images whose retention window has passed.';

    public function handle(PurgeExpiredResults $action): int
    {
        $purged = $action->handle();

        $this->info("Purged {$purged} try-on result(s).");

        return self::SUCCESS;
    }
}
