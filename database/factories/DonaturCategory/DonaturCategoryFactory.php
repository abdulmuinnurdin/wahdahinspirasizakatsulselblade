<?php

namespace Database\Factories\DonaturCategory;

use App\Models\DonaturCategory\DonaturCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonaturCategory>
 */
class DonaturCategoryFactory extends Factory
{
    protected $model = DonaturCategory::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
