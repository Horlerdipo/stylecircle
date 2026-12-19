<?php

namespace App\DTOs\Groups;

final readonly class CreateGroupData
{
    /**
     * @param  array<int, string>  $garmentIds
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public array $garmentIds,
        public ?int $confidenceBefore,
    ) {}

    /**
     * @param  array{
     *     title: string,
     *     description?: string|null,
     *     garment_ids: array<int, string>,
     *     confidence_before?: int|null
     * }  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            title: $validated['title'],
            description: $validated['description'] ?? null,
            garmentIds: array_values($validated['garment_ids']),
            confidenceBefore: $validated['confidence_before'] ?? null,
        );
    }
}
