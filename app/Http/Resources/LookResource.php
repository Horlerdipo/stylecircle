<?php

namespace App\Http\Resources;

use App\Models\Garment;
use App\Models\Look;
use App\Models\LookGarment;
use App\Models\VtoSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Look
 */
class LookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $session = $this->relationLoaded('vtoSession') ? $this->vtoSession : null;

        return [
            'id' => $this->id,
            'version' => $this->version,
            'status' => $this->status->value,
            'note' => $this->note,
            'parent_look_id' => $this->parent_look_id,
            'image_url' => $session instanceof VtoSession
                ? VtoSession::signedImageUrl($session)
                : null,
            'garments' => $this->whenLoaded('garments', fn () => $this->garments
                ->map(function (Garment $garment) use ($request) {
                    /** @var LookGarment $pivot */
                    $pivot = $garment->getRelation('pivot');

                    return [
                        ...(new GarmentResource($garment))->toArray($request),
                        'slot' => $pivot->slot,
                        'position' => $pivot->position,
                    ];
                })
                ->values()),
        ];
    }
}
