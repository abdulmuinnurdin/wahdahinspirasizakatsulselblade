<?php

namespace Database\Factories\AmilTraining;

use App\Models\Amil\Amil;
use App\Models\AmilTraining\AmilTraining;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilTraining>
 */
class AmilTrainingFactory extends Factory
{
    protected $model = AmilTraining::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'name' => fake()->jobTitle().' Training',
            'organizer' => fake()->company(),
            'start_date' => fake()->date(),
            'end_date' => null,
            'expires_at' => null,
            'certificate_number' => null,
            'document_id' => null,
        ];
    }
}
