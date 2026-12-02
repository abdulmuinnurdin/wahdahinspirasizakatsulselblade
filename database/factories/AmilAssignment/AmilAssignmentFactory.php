<?php

namespace Database\Factories\AmilAssignment;

use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Position\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilAssignment>
 */
class AmilAssignmentFactory extends Factory
{
    protected $model = AmilAssignment::class;

    public function definition(): array
    {
        return [
            'organization_member_id' => OrganizationMember::factory(),
            'organization_unit_id' => OrganizationUnit::factory(),
            'position_id' => Position::factory(),
            'is_primary' => false,
            'status' => AmilAssignment::STATUS_ACTIVE,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'reason' => null,
            'notes' => null,
        ];
    }
}
