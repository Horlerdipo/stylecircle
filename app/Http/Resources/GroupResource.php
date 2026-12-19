<?php

namespace App\Http\Resources;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Group
 */
class GroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'invite_code' => $this->invite_code,
            'invite_url' => route('groups.join', ['invite_code' => $this->invite_code]),
            'join_mode' => $this->join_mode->value,
            'status' => $this->status->value,
            'member_cap' => $this->member_cap,
            'expires_at' => $this->expires_at->toIso8601String(),
            'event_seq' => $this->event_seq,
            'is_owner' => $request->user()?->id === $this->owner_id,
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
            ]),
        ];
    }
}
