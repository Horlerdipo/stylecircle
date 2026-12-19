<?php

namespace App\Http\Resources;

use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $member */
        $member = $this->resource;

        /** @var GroupMember $pivot */
        $pivot = $member->getRelation('pivot');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_path' => $this->avatar_path,
            'role' => $pivot->role,
            'joined_at' => $pivot->joined_at,
        ];
    }
}
