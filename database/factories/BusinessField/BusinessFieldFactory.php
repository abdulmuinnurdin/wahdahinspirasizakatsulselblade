<?php

namespace Database\Factories\BusinessField;

use App\Models\BusinessField\BusinessField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessField>
 */
class BusinessFieldFactory extends Factory
{
    protected $model = BusinessField::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
