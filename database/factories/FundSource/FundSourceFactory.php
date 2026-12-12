<?php

namespace Database\Factories\FundSource;

use App\Models\FundSource\FundSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundSource>
 */
class FundSourceFactory extends Factory
{
    protected $model = FundSource::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
