<?php

namespace Database\Factories\ProgramDisbursement;

use App\Models\AsnafCategory\AsnafCategory;
use App\Models\DistributionType\DistributionType;
use App\Models\FundSource\FundSource;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProgramDisbursement>
 */
class ProgramDisbursementFactory extends Factory
{
    protected $model = ProgramDisbursement::class;

    public function definition(): array
    {
        return [
            'disbursement_code' => 'SPP-'.Str::padLeft((string) fake()->unique()->numberBetween(1, 999999), 6, '0'),
            'campaign_id' => ProgramCampaign::factory(),
            'organization_unit_id' => OrganizationUnit::factory(),
            'activity_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'asnaf_category_id' => AsnafCategory::factory(),
            'mustahik_count' => fake()->numberBetween(1, 100),
            'pm_count' => fake()->numberBetween(1, 100),
            'requested_amount' => fake()->randomFloat(2, 1000000, 100000000),
            'fund_source_id' => FundSource::factory(),
            'distribution_type_id' => DistributionType::factory(),
            'notes' => fake()->optional()->sentence(),
            'status' => ProgramDisbursement::STATUS_SUBMITTED,
            'current_tier_organization_unit_id' => null,
            'disbursed_at' => null,
            'disbursed_by' => null,
        ];
    }
}
