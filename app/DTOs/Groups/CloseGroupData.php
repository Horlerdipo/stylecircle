<?php

namespace App\DTOs\Groups;

use App\Enums\OutcomeDecision;

final readonly class CloseGroupData
{
    public function __construct(
        public OutcomeDecision $decision,
        public ?string $garmentId,
        public ?int $confidenceAfter,
    ) {}

    /**
     * @param  array{decision: string, garment_id?: string|null, confidence_after?: int|null}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            decision: OutcomeDecision::from($validated['decision']),
            garmentId: $validated['garment_id'] ?? null,
            confidenceAfter: $validated['confidence_after'] ?? null,
        );
    }
}
