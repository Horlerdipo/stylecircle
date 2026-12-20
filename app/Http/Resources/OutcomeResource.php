<?php

namespace App\Http\Resources;

use App\Models\Outcome;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Outcome
 */
class OutcomeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $before = $this->confidence_before;
        $after = $this->confidence_after;

        return [
            'decision' => $this->decision->value,
            'garment_id' => $this->garment_id,
            'confidence_before' => $before,
            'confidence_after' => $after,
            'confidence_delta' => $before !== null && $after !== null ? $after - $before : null,
            'decided_at' => $this->decided_at?->toIso8601String(),
        ];
    }
}
