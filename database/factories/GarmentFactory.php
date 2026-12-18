<?php

namespace Database\Factories;

use App\Enums\GarmentCategory;
use App\Enums\GarmentSource;
use App\Models\Garment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Garment>
 */
class GarmentFactory extends Factory
{
    protected $model = Garment::class;

    public function definition(): array
    {
        return [
            'source' => GarmentSource::Catalog,
            'merchant' => fake()->company(),
            'product_url' => fake()->url(),
            'title' => Str::title(fake()->words(3, true)),
            'category' => fake()->randomElement(GarmentCategory::cases()),
            'price_minor' => fake()->numberBetween(2000, 50000),
            'currency' => 'USD',
            'image_path' => 'garments/'.Str::uuid().'.jpg',
            'image_sha256' => hash('sha256', Str::uuid()->toString()),
            'vto_supported' => true,
        ];
    }
}
