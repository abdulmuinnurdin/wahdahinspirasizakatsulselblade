<?php

namespace Database\Factories\DonaturType;

use App\Models\DonaturType\DonaturType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonaturType>
 */
class DonaturTypeFactory extends Factory
{
    protected $model = DonaturType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
