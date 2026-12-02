<?php

namespace Database\Factories\AccessLevel;

use App\Models\AccessLevel\AccessLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessLevel>
 */
class AccessLevelFactory extends Factory
{
    protected $model = AccessLevel::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('LEVEL-????'),
            'name' => fake()->unique()->word(),
        ];
    }
}
