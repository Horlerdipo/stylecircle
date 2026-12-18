<?php

namespace App\Jobs;

use App\Actions\Vto\PollVtoSession;
use App\Exceptions\RetryLater;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PollVtoTryOn implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public string $sessionId) {}

    public function handle(PollVtoSession $action): void
    {
        try {
            $action->handle($this->sessionId);
        } catch (RetryLater $e) {
            $this->release($e->seconds);
        }
    }
}
