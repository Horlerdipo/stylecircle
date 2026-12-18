<?php

namespace Database\Factories;

use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProfilePhoto>
 */
class ProfilePhotoFactory extends Factory
{
    protected $model = ProfilePhoto::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'storage_path' => 'photos/'.Str::uuid().'.jpg',
            'sha256' => hash('sha256', Str::uuid()->toString()),
            'consent_at' => now(),
            'is_active' => true,
        ];
    }
}
