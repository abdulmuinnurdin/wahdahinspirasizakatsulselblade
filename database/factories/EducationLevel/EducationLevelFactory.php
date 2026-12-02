<?php

namespace Database\Factories\EducationLevel;

use App\Models\EducationLevel\EducationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EducationLevel>
 */
class EducationLevelFactory extends Factory
{
    protected $model = EducationLevel::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('EDU-????'),
            'name' => fake()->unique()->word(),
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }
}
