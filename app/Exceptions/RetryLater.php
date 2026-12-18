<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown by an Action when the work should be retried later by the queue
 * worker (rate limits, provider backoff, polling cadence).
 */
class RetryLater extends Exception
{
    public function __construct(
        public readonly int $seconds,
        string $message = 'Retry later.',
    ) {
        parent::__construct($message);
    }
}
