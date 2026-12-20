<?php

namespace App\Http\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Comment
 */
class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'garment_id' => $this->garment_id,
            'look_id' => $this->look_id,
            'body' => $this->body,
            'parent_id' => $this->parent_id,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'garment' => $this->whenLoaded('garment', fn () => $this->garment === null ? null : [
                'id' => $this->garment->id,
                'title' => $this->garment->title,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
