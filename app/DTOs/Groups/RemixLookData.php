<?php

namespace App\DTOs\Groups;

final readonly class RemixLookData
{
    /**
     * @param  array<int, string>  $add
     * @param  array<int, string>  $remove
     * @param  array<int, array{out: string, in: string}>  $swap
     */
    public function __construct(
        public int $baseVersion,
        public array $add,
        public array $remove,
        public array $swap,
        public ?string $note,
    ) {}

    /**
     * @param  array{
     *     base_version: int,
     *     add?: array<int, string>,
     *     remove?: array<int, string>,
     *     swap?: array<int, array{out: string, in: string}>,
     *     note?: string|null
     * }  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            baseVersion: $validated['base_version'],
            add: array_values($validated['add'] ?? []),
            remove: array_values($validated['remove'] ?? []),
            swap: array_values($validated['swap'] ?? []),
            note: $validated['note'] ?? null,
        );
    }
}
