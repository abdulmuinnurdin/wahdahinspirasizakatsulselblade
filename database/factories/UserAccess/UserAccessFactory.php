<?php

namespace Database\Factories\UserAccess;

use App\Models\AccessLevel\AccessLevel;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserAccess>
 */
class UserAccessFactory extends Factory
{
    protected $model = UserAccess::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'access_level_id' => AccessLevel::factory(),
            'organization_unit_id' => null,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }
}
