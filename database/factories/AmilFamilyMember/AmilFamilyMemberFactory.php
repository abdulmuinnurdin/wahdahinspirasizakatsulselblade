<?php

namespace Database\Factories\AmilFamilyMember;

use App\Models\Amil\Amil;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilFamilyMember>
 */
class AmilFamilyMemberFactory extends Factory
{
    protected $model = AmilFamilyMember::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'relationship_type' => AmilFamilyMember::RELATIONSHIP_CHILD,
            'name' => fake()->name(),
            'date_of_birth' => fake()->date(),
            'notes' => null,
        ];
    }
}
