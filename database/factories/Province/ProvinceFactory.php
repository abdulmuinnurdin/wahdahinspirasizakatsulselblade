<?php

namespace Database\Factories\Province;

use App\Models\Country\Country;
use App\Models\Province\Province;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Province>
 */
class ProvinceFactory extends Factory
{
    protected $model = Province::class;

    public function definition(): array
    {
        return [
            'country_id' => Country::factory(),
            'code' => fake()->unique()->lexify('PR-????'),
            'name' => fake()->unique()->state(),
            'is_active' => true,
        ];
    }
}
