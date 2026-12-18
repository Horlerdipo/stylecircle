<?php

namespace App\Actions\Vto;

use App\Enums\VtoStatus;
use App\Exceptions\RetryLater;
use App\Models\VtoSession;
use App\Services\Clothsy\ClothsyException;
use App\Services\Clothsy\ClothsyGateway;
use Throwable;

final class PollVtoSession
{
    public function __construct(
        private readonly ClothsyGateway $clothsy,
        private readonly CompleteVtoSession $complete,
        private readonly FailVtoSession $fail,
    ) {}

    public function handle(string $sessionId): void
    {
        $session = VtoSession::find($sessionId);

        if (! $session instanceof VtoSession
            || $session->status !== VtoStatus::Processing
            || $session->clothsy_tryon_id === null) {
            return;
        }

        if ($session->started_at?->lt(now()->subMinutes(5))) {
            $this->fail->handle($session, 'TIMEOUT', 'The try-on took too long. Try again.');

            return;
        }

        try {
            $result = $this->clothsy->getTryOn($session->clothsy_tryon_id);
        } catch (ClothsyException $e) {
            if ($e->isRetryable() && $session->attempts < 3) {
                throw new RetryLater(10, 'Clothsy status unavailable.');
            }

            $this->fail->handle($session, $e->errorCode, $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->fail->handle($session, 'POLL_FAILED', 'The try-on status could not be checked.');

            return;
        }

        match ($result['status']) {
            'success' => $this->complete->handle($session, (string) ($result['resultUrl'] ?? '')),
            'failed' => $this->fail->handle(
                $session,
                'TRYON_FAILED',
                (string) ($result['message'] ?? 'The try-on failed. Your credit has been returned.'),
            ),
            default => throw new RetryLater($this->pollDelay(), 'Try-on still rendering.'),
        };
    }

    private function pollDelay(): int
    {
        $value = config('services.clothsy.poll_interval');

        return is_numeric($value) ? (int) $value : 2;
    }
}
