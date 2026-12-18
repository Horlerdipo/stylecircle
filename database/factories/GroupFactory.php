<?php

namespace Database\Factories;

use App\Enums\GroupJoinMode;
use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'invite_code' => Str::random(10),
            'join_mode' => GroupJoinMode::Open,
            'status' => GroupStatus::Active,
            'member_cap' => 200,
            'expires_at' => now()->addDays(7),
        ];
    }
}
