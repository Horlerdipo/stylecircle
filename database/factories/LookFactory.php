<?php

namespace Database\Factories;

use App\Enums\LookStatus;
use App\Models\Group;
use App\Models\Look;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Look>
 */
class LookFactory extends Factory
{
    protected $model = Look::class;

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'version' => 1,
            'created_by' => User::factory(),
            'note' => null,
            'status' => LookStatus::Rendering,
        ];
    }
}
