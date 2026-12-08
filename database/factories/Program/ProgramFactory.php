<?php

namespace Database\Factories\Program;

use App\Models\AnnualGoal\AnnualGoal;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Program\Program;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    protected $model = Program::class;

    public function definition(): array
    {
        return [
            'program_code' => 'PRG-'.Str::padLeft((string) fake()->unique()->numberBetween(1, 999999), 6, '0'),
            'annual_goal_id' => AnnualGoal::factory(),
            'cluster_id' => ProgramCluster::factory(),
            'field_id' => ProgramField::factory(),
            'organization_unit_id' => OrganizationUnit::factory(),
            'name' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'target_amount' => fake()->randomFloat(2, 10000000, 1000000000),
            'status' => Program::STATUS_ACTIVE,
        ];
    }
}
