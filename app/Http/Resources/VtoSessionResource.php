<?php

namespace App\Http\Resources;

use App\Enums\VtoStatus;
use App\Models\VtoSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VtoSession
 */
class VtoSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var VtoSession $session */
        $session = $this->resource;

        $isQueued = $session->status === VtoStatus::Queued;
        $isSucceeded = $session->status === VtoStatus::Succeeded;

        return [
            'id' => $session->id,
            'kind' => $session->kind->value,
            'status' => $session->status->value,
            'garment_id' => $session->garment_id,
            'queue_position' => $isQueued ? VtoSession::queuePositionFor($session) : null,
            'result_url' => $isSucceeded ? VtoSession::signedImageUrl($session) : null,
            'ai_label' => $isSucceeded,
            'is_shared' => $session->shared_to_group_at !== null,
            'shared_at' => $session->shared_to_group_at?->toIso8601String(),
            'garment' => $this->whenLoaded('garment', fn () => [
                'id' => $session->garment->id,
                'title' => $session->garment->title,
            ]),
            'error' => $session->error_code === null ? null : [
                'code' => $session->error_code,
                'message' => $session->error_message,
                'action' => self::suggestedAction($session),
            ],
            'created_at' => $session->created_at?->toIso8601String(),
            'completed_at' => $session->completed_at?->toIso8601String(),
        ];
    }

    private static function suggestedAction(VtoSession $session): string
    {
        return match ($session->error_code) {
            'PERSON_PHOTO_REJECTED' => 'reupload',
            'RATE_LIMITED', 'UNAVAILABLE', 'INTERNAL_ERROR', 'START_FAILED' => 'retry',
            default => 'none',
        };
    }
}
