<?php

namespace Database\Factories\AmilEducation;

use App\Models\Amil\Amil;
use App\Models\AmilEducation\AmilEducation;
use App\Models\EducationLevel\EducationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilEducation>
 */
class AmilEducationFactory extends Factory
{
    protected $model = AmilEducation::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'education_level_id' => EducationLevel::factory(),
            'institution_name' => fake()->company(),
            'graduation_year' => fake()->numberBetween(1990, 2025),
        ];
    }
}
