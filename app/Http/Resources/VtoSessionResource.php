<?php

namespace App\Http\Resources;

use App\Enums\VtoStatus;
use App\Models\VtoSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin VtoSession
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $completed_at
 */
class VtoSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isQueued = $this->status === VtoStatus::Queued;
        $isSucceeded = $this->status === VtoStatus::Succeeded;

        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            'queue_position' => $isQueued ? $this->queuePositionFor($this->resource) : null,
            'result_url' => $isSucceeded ? $this->signedImageUrl($this->resource) : null,
            'ai_label' => $isSucceeded,
            'error' => $this->error_code === null ? null : [
                'code' => $this->error_code,
                'message' => $this->error_message,
                'action' => $this->suggestedAction(),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }

    private function suggestedAction(): string
    {
        return match ($this->error_code) {
            'PERSON_PHOTO_REJECTED' => 'reupload',
            'RATE_LIMITED', 'UNAVAILABLE', 'INTERNAL_ERROR', 'START_FAILED' => 'retry',
            default => 'none',
        };
    }
}
