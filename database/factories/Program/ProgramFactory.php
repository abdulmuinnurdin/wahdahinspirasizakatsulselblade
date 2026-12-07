<?php

namespace Database\Factories\Program;

use App\Models\Program\Program;
use App\Models\ProgramField\ProgramField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    protected $model = Program::class;

    public function definition(): array
    {
        return [
            'program_field_id' => ProgramField::factory(),
            'name' => fake()->unique()->words(3, true),
            'is_active' => true,
        ];
    }
}
