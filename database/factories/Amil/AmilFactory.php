<?php

namespace Database\Factories\Amil;

use App\Models\Amil\Amil;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Amil>
 */
class AmilFactory extends Factory
{
    protected $model = Amil::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'code' => fake()->unique()->lexify('AMIL-????'),
            'full_name' => fake()->name(),
            'place_of_birth' => fake()->city(),
            'date_of_birth' => fake()->date(),
            'phone' => fake()->phoneNumber(),
            'avatar_path' => null,
            'started_at' => fake()->date(),
            'status' => Amil::STATUS_ACTIVE,
        ];
    }
}
