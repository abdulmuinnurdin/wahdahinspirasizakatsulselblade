<?php

namespace Database\Factories\ProgramCampaign;

use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramCampaign>
 */
class ProgramCampaignFactory extends Factory
{
    protected $model = ProgramCampaign::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'program_id' => Program::factory(),
            'name' => fake()->sentence(4),
            'start_date' => $start,
            'end_date' => fake()->dateTimeBetween($start, '+3 months'),
            'target_amount' => fake()->randomFloat(2, 5000000, 500000000),
            'description' => fake()->optional()->paragraph(),
            'status' => ProgramCampaign::STATUS_ONGOING,
        ];
    }
}
