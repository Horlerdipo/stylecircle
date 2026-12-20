<?php

namespace App\Console\Commands;

use App\Actions\Groups\ExpireGroups;
use Illuminate\Console\Command;

class ExpireGroupsCommand extends Command
{
    protected $signature = 'groups:expire';

    protected $description = 'Mark circles whose expiry date has passed as expired.';

    public function handle(ExpireGroups $action): int
    {
        $expired = $action->handle();

        $this->info("Expired {$expired} circle(s).");

        return self::SUCCESS;
    }
}
