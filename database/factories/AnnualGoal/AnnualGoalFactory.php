<?php

namespace Database\Factories\AnnualGoal;

use App\Models\AnnualGoal\AnnualGoal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnnualGoal>
 */
class AnnualGoalFactory extends Factory
{
    protected $model = AnnualGoal::class;

    public function definition(): array
    {
        return [
            'year' => fake()->unique()->numberBetween(2025, 2100),
            'name' => 'Goals Tahunan '.fake()->year(),
            'target_amount' => fake()->randomFloat(2, 100000000, 10000000000),
            'description' => fake()->optional()->sentence(),
            'status' => AnnualGoal::STATUS_ACTIVE,
        ];
    }
}
