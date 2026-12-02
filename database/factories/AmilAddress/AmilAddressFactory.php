<?php

namespace Database\Factories\AmilAddress;

use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilAddress>
 */
class AmilAddressFactory extends Factory
{
    protected $model = AmilAddress::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'address_type' => fake()->randomElement(['KTP', 'Domisili']),
            'address' => fake()->address(),
            'postal_code' => fake()->postcode(),
            'is_primary' => false,
        ];
    }
}
