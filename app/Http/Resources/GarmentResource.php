<?php

namespace App\Http\Resources;

use App\Models\Garment;
use App\Support\Disks;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Garment
 */
class GarmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category->value,
            'image_url' => Disks::publicDisk()->url($this->image_path),
            'merchant' => $this->merchant,
            'product_url' => $this->product_url,
            'price_minor' => $this->price_minor,
            'currency' => $this->currency,
            'vto_supported' => (bool) $this->vto_supported,
        ];
    }
}
