<?php

namespace App\DTOs\Garments;

use App\Enums\GarmentCategory;

final readonly class CreateGarmentData
{
    public function __construct(
        public string $title,
        public GarmentCategory $category,
        public ?string $merchant = null,
        public ?int $priceMinor = null,
        public ?string $currency = null,
        public ?string $productUrl = null,
    ) {}

    /**
     * @param  array{
     *     title: string,
     *     category: string,
     *     merchant?: string|null,
     *     price_minor?: int|null,
     *     currency?: string|null,
     *     product_url?: string|null
     * }  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            title: $validated['title'],
            category: GarmentCategory::from($validated['category']),
            merchant: $validated['merchant'] ?? null,
            priceMinor: $validated['price_minor'] ?? null,
            currency: $validated['currency'] ?? null,
            productUrl: $validated['product_url'] ?? null,
        );
    }
}
