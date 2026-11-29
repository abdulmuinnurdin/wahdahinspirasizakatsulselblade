<?php

namespace Database\Factories\Outlet;

use App\Models\City\City;
use App\Models\Outlet\Outlet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Outlet>
 */
class OutletFactory extends Factory
{
    protected $model = Outlet::class;

    public function definition(): array
    {
        return [
            'city_id' => City::factory(),
            'code' => fake()->unique()->lexify('OT-????'),
            'name' => fake()->unique()->company(),
            'is_active' => true,
        ];
    }
}
