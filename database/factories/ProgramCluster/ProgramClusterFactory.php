<?php

namespace Database\Factories\ProgramCluster;

use App\Models\ProgramCluster\ProgramCluster;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramCluster>
 */
class ProgramClusterFactory extends Factory
{
    protected $model = ProgramCluster::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'is_active' => true,
        ];
    }
}
