<?php

namespace Database\Factories\Position;

use App\Models\Position\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
{
    protected $model = Position::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('POS-????'),
            'name' => fake()->unique()->jobTitle(),
            'is_active' => true,
        ];
    }
}
