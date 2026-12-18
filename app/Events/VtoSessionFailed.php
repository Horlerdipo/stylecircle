<?php

namespace App\Events;

use App\Models\VtoSession;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VtoSessionFailed implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $tries = 3;

    public string $queue = 'broadcasts';

    public function __construct(public VtoSession $session) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.'.$this->session->requester_id)];
    }

    public function broadcastAs(): string
    {
        return 'VtoSessionFailed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'session_id' => $this->session->id,
            'status' => 'failed',
            'code' => $this->session->error_code,
            'message' => $this->session->error_message,
            'action' => $this->action(),
        ];
    }

    private function action(): string
    {
        return match ($this->session->error_code) {
            'PERSON_PHOTO_REJECTED' => 'reupload',
            'RATE_LIMITED', 'UNAVAILABLE', 'INTERNAL_ERROR', 'START_FAILED' => 'retry',
            default => 'none',
        };
    }
}
