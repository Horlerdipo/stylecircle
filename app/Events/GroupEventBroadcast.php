<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * One envelope for every group event. The payload mirrors the stored
 * group_events row, so live updates and reconnect replay use one reducer.
 *
 * Scalars only: group_events has a composite key, so the model itself cannot
 * be serialized onto the queue.
 */
class GroupEventBroadcast implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $tries = 3;

    public string $queue = 'broadcasts';

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $groupId,
        public int $seq,
        public string $type,
        public array $payload,
        public ?string $createdAt = null,
    ) {}

    /**
     * @return array<int, PresenceChannel>
     */
    public function broadcastOn(): array
    {
        return [new PresenceChannel('group.'.$this->groupId)];
    }

    public function broadcastAs(): string
    {
        return 'GroupEvent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'seq' => $this->seq,
            'type' => $this->type,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
        ];
    }
}
