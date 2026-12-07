<?php

namespace Database\Factories\Occupation;

use App\Models\Occupation\Occupation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Occupation>
 */
class OccupationFactory extends Factory
{
    protected $model = Occupation::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->jobTitle(),
            'is_entrepreneur' => false,
            'is_active' => true,
        ];
    }
}
