<?php

namespace App\Http\Resources;

use App\Models\ProfilePhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin ProfilePhoto
 *
 * @property Carbon|null $consent_at
 * @property Carbon|null $created_at
 */
class ProfilePhotoResource extends JsonResource
{
    /**
     * Photos are private: the response never exposes a durable URL, only an
     * id the owner can exchange for a signed, short-lived link.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'is_active' => (bool) $this->is_active,
            'consent_at' => $this->consent_at?->toIso8601String(),
            'clothsy_ready' => $this->hasFreshClothsyImage(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
