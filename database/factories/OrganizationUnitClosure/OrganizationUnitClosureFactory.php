<?php

namespace Database\Factories\OrganizationUnitClosure;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationUnitClosure>
 */
class OrganizationUnitClosureFactory extends Factory
{
    protected $model = OrganizationUnitClosure::class;

    public function definition(): array
    {
        return [
            'ancestor_id' => OrganizationUnit::factory(),
            'descendant_id' => OrganizationUnit::factory(),
            'depth' => 0,
        ];
    }
}
