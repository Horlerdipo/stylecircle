<?php

namespace App\Jobs;

use App\Actions\Vto\StartVtoSession;
use App\Exceptions\RetryLater;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class StartVtoTryOn implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public string $sessionId) {}

    public function handle(StartVtoSession $action): void
    {
        try {
            $action->handle($this->sessionId);
        } catch (RetryLater $e) {
            $this->release($e->seconds);
        }
    }
}
