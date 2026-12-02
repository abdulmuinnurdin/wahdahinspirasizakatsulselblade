<?php

namespace Database\Factories\EmploymentType;

use App\Models\EmploymentType\EmploymentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmploymentType>
 */
class EmploymentTypeFactory extends Factory
{
    protected $model = EmploymentType::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('EMP-????'),
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
