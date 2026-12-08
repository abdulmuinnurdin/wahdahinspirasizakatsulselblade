<?php

namespace Database\Factories\ProgramField;

use App\Models\ProgramField\ProgramField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramField>
 */
class ProgramFieldFactory extends Factory
{
    protected $model = ProgramField::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'is_active' => true,
        ];
    }
}
