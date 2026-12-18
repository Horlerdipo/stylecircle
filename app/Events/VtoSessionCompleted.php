<?php

namespace App\Events;

use App\Models\VtoSession;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VtoSessionCompleted implements ShouldBroadcast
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
        return 'VtoSessionCompleted';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'session_id' => $this->session->id,
            'status' => 'succeeded',
            'result_url' => VtoSession::signedImageUrl($this->session),
            'ai_label' => true,
        ];
    }
}
