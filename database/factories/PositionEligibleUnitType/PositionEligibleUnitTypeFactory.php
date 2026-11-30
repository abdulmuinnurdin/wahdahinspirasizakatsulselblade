<?php

namespace Database\Factories\PositionEligibleUnitType;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Position\Position;
use App\Models\PositionEligibleUnitType\PositionEligibleUnitType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PositionEligibleUnitType>
 */
class PositionEligibleUnitTypeFactory extends Factory
{
    protected $model = PositionEligibleUnitType::class;

    public function definition(): array
    {
        return [
            'position_id' => Position::factory(),
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
        ];
    }
}
