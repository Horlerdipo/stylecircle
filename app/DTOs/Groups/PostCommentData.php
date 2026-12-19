<?php

namespace App\DTOs\Groups;

final readonly class PostCommentData
{
    public function __construct(
        public string $body,
        public ?string $garmentId = null,
        public ?string $parentId = null,
    ) {}

    /**
     * @param  array{body: string, garment_id?: string|null, parent_id?: string|null}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            body: $validated['body'],
            garmentId: $validated['garment_id'] ?? null,
            parentId: $validated['parent_id'] ?? null,
        );
    }
}
