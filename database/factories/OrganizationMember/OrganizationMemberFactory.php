<?php

namespace Database\Factories\OrganizationMember;

use App\Models\Amil\Amil;
use App\Models\OrganizationMember\OrganizationMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationMember>
 */
class OrganizationMemberFactory extends Factory
{
    protected $model = OrganizationMember::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'status' => OrganizationMember::STATUS_ACTIVE,
            'starts_at' => fake()->date(),
            'ends_at' => null,
        ];
    }
}
