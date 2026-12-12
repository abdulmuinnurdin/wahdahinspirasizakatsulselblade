<?php

namespace Database\Factories\AsnafCategory;

use App\Models\AsnafCategory\AsnafCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AsnafCategory>
 */
class AsnafCategoryFactory extends Factory
{
    protected $model = AsnafCategory::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
