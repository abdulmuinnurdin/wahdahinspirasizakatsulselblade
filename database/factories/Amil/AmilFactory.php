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
            'started_at' => fake()->date(),
            'status' => Amil::STATUS_ACTIVE,
        ];
    }

    /** Nomor WA kanonik 62xxx (OQ-WA-04) — target WhatsappChannel. */
    public function withWhatsappNumber(string $number = '6281234567890'): static
    {
        return $this->state(fn () => ['whatsapp_number' => $number]);
    }
}
