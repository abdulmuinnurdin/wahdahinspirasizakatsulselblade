<?php

namespace Database\Factories\DistributionType;

use App\Models\DistributionType\DistributionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributionType>
 */
class DistributionTypeFactory extends Factory
{
    protected $model = DistributionType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
