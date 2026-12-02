<?php

namespace Database\Factories\AmilCertification;

use App\Models\Amil\Amil;
use App\Models\AmilCertification\AmilCertification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilCertification>
 */
class AmilCertificationFactory extends Factory
{
    protected $model = AmilCertification::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'name' => fake()->jobTitle().' Certification',
            'issuer' => fake()->company(),
            'certificate_number' => fake()->unique()->bothify('CERT-####'),
            'issued_at' => fake()->date(),
            'expires_at' => null,
            'document_id' => null,
        ];
    }
}
