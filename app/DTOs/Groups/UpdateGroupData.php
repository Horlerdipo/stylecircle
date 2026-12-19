<?php

namespace App\DTOs\Groups;

use App\Enums\GroupJoinMode;
use Illuminate\Support\Carbon;

final readonly class UpdateGroupData
{
    public function __construct(
        public ?string $title = null,
        public bool $descriptionProvided = false,
        public ?string $description = null,
        public ?GroupJoinMode $joinMode = null,
        public ?Carbon $expiresAt = null,
    ) {}

    /**
     * @param  array{
     *     title?: string,
     *     description?: string|null,
     *     join_mode?: string,
     *     expires_at?: string
     * }  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            title: $validated['title'] ?? null,
            descriptionProvided: array_key_exists('description', $validated),
            description: $validated['description'] ?? null,
            joinMode: array_key_exists('join_mode', $validated)
                ? GroupJoinMode::from($validated['join_mode'])
                : null,
            expiresAt: array_key_exists('expires_at', $validated)
                ? Carbon::parse($validated['expires_at'])
                : null,
        );
    }

    /**
     * Only fields the owner actually sent are written.
     *
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        $attributes = [];

        if ($this->title !== null) {
            $attributes['title'] = $this->title;
        }

        if ($this->descriptionProvided) {
            $attributes['description'] = $this->description;
        }

        if ($this->joinMode !== null) {
            $attributes['join_mode'] = $this->joinMode;
        }

        if ($this->expiresAt !== null) {
            $attributes['expires_at'] = $this->expiresAt;
        }

        return $attributes;
    }
}
