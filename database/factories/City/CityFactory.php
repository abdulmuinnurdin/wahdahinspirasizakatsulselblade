<?php

namespace Database\Factories\City;

use App\Models\City\City;
use App\Models\Province\Province;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    protected $model = City::class;

    public function definition(): array
    {
        return [
            'province_id' => Province::factory(),
            'code' => fake()->unique()->lexify('CT-????'),
            'name' => fake()->unique()->city(),
            'is_active' => true,
        ];
    }
}
