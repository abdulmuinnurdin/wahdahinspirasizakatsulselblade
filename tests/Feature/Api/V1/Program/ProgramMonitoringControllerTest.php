<?php

namespace Tests\Feature\Api\V1\Program;

use App\Contracts\CampaignDonationSource;
use App\Models\AnnualGoal\AnnualGoal;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Dashboard Monitoring Program (FR-PRG-10, AC-PRG-14). */
class ProgramMonitoringControllerTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private array $provinceA;

    private User $user;

    private AnnualGoal $goal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provinceA = $this->createProvinceWithOutlets();
        $this->user = $this->userWithProvinceScope($this->provinceA['unit'], ['program.view', 'program-disbursement.view']);
        $this->goal = AnnualGoal::factory()->create(['year' => 2026, 'target_amount' => 1000]);
    }

    private function fetch(string $uri, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->user, 'sanctum')->getJson($uri, ['Accept' => self::MEDIA_TYPE]);
    }

    private function program(array $attributes = []): Program
    {
        return Program::factory()->create([
            'annual_goal_id' => $this->goal->id,
            'organization_unit_id' => $this->provinceA['unit']->id,
            ...$attributes,
        ]);
    }

    private function campaign(Program $program): ProgramCampaign
    {
        return ProgramCampaign::factory()->create(['program_id' => $program->id]);
    }

    /** @param array<string, int> $amounts status => nominal */
    private function disbursements(ProgramCampaign $campaign, array $amounts): void
    {
        foreach ($amounts as $status => $amount) {
            ProgramDisbursement::factory()->create([
                'campaign_id' => $campaign->id, 'status' => $status, 'requested_amount' => $amount,
            ]);
        }
    }

    private function outletUnit(int $index): OrganizationUnit
    {
        return OrganizationUnit::query()->where('outlet_id', $this->provinceA['outlets'][$index]->id)->sole();
    }

    /** @param array<int, float> $totals campaign_id => donasi */
    private function fakeDonations(array $totals): void
    {
        $this->app->instance(CampaignDonationSource::class, new class($totals) implements CampaignDonationSource
        {
            public function __construct(private array $totals) {}

            public function isAvailable(): bool
            {
                return true;
            }

            public function totalsByCampaign(array $campaignIds): array
            {
                return array_intersect_key($this->totals, array_flip($campaignIds));
            }
        });
    }

    public function test_totals_are_aggregated_by_status_per_program(): void
    {
        $program = $this->program();
        $this->disbursements($this->campaign($program), ['submitted' => 10, 'in_review' => 20, 'rejected' => 40]);
        $this->disbursements($this->campaign($program), ['approved' => 80, 'disbursed' => 160]);

        $response = $this->fetch('/api/v1/program-monitoring?filter[year]=2026');

        $response->assertOk()
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('data.0.type', 'program-monitorings')
            ->assertJsonPath('data.0.id', (string) $program->id)
            ->assertJsonPath('data.0.attributes.submitted_amount', '310.00')
            ->assertJsonPath('data.0.attributes.approved_amount', '240.00')
            ->assertJsonPath('data.0.attributes.disbursed_amount', '160.00')
            ->assertJsonPath('data.0.attributes.disbursed_amount_formatted', 'Rp. 160,-')
            ->assertJsonPath('meta.summary.annual_goal.year', 2026);
        $this->assertEquals(16, $response->json('data.0.attributes.goal_achievement_percentage'));
        $this->assertEquals(16, $response->json('meta.summary.goal_achievement_percentage'));

        $this->recordApiExample('v1', 'Program Monitoring', 'List Program Monitoring', 'GET', '/api/v1/program-monitoring?filter[year]=2026', $response);
    }

    public function test_donation_is_zero_when_campaign_has_no_transactions(): void
    {
        $this->disbursements($this->campaign($this->program()), ['disbursed' => 100]);

        $this->fetch('/api/v1/program-monitoring')
            ->assertOk()
            ->assertJsonPath('meta.donation_available', true)
            ->assertJsonPath('data.0.attributes.donation_amount', '0.00')
            ->assertJsonPath('data.0.attributes.distribution_percentage', null)
            ->assertJsonPath('meta.summary.donation_amount', '0.00')
            ->assertJsonPath('meta.summary.distribution_percentage', null)
            ->assertJsonPath('meta.summary.goal_achievement_percentage', null);
    }

    public function test_donation_amount_comes_from_donation_transactions(): void
    {
        $campaign = $this->campaign($this->program());
        $this->disbursements($campaign, ['disbursed' => 50]);
        DonationTransaction::factory()->create(['campaign_id' => $campaign->id, 'amount' => 150, 'status' => DonationTransaction::STATUS_SUCCESS]);
        DonationTransaction::factory()->create(['campaign_id' => $campaign->id, 'amount' => 50, 'status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);
        DonationTransaction::factory()->create(['campaign_id' => $campaign->id, 'amount' => 1000, 'status' => DonationTransaction::STATUS_CANCELLED]);

        $response = $this->fetch('/api/v1/program-monitoring')
            ->assertOk()
            ->assertJsonPath('meta.donation_available', true)
            ->assertJsonPath('data.0.attributes.donation_amount', '200.00')
            ->assertJsonPath('meta.summary.donation_amount', '200.00');
        $this->assertEquals(25, $response->json('data.0.attributes.distribution_percentage'));
    }

    public function test_program_without_campaign_returns_zero_totals(): void
    {
        $this->program();

        $this->fetch('/api/v1/program-monitoring')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.submitted_amount', '0.00')
            ->assertJsonPath('data.0.attributes.disbursed_amount', '0.00');
    }

    public function test_empty_result_returns_zero_summary(): void
    {
        $this->fetch('/api/v1/program-monitoring?filter[year]=1999')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.summary.program_count', 0)
            ->assertJsonPath('meta.summary.annual_goal', null)
            ->assertJsonPath('meta.summary.submitted_amount', '0.00');
    }

    public function test_distribution_percentage_uses_donation_source_when_available(): void
    {
        $program = $this->program();
        $first = $this->campaign($program);
        $second = $this->campaign($program);
        $this->disbursements($first, ['disbursed' => 50]);
        $this->fakeDonations([$first->id => 150.0, $second->id => 50.0]);

        $response = $this->fetch('/api/v1/program-monitoring')
            ->assertOk()
            ->assertJsonPath('meta.donation_available', true)
            ->assertJsonPath('data.0.attributes.donation_amount', '200.00')
            ->assertJsonPath('meta.summary.donation_amount', '200.00');
        $this->assertEquals(25, $response->json('data.0.attributes.distribution_percentage'));
    }

    public function test_summary_covers_all_pages(): void
    {
        $this->disbursements($this->campaign($this->program()), ['disbursed' => 100]);
        $this->disbursements($this->campaign($this->program()), ['disbursed' => 300]);

        $this->fetch('/api/v1/program-monitoring?page[size]=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.program_count', 2)
            ->assertJsonPath('meta.summary.disbursed_amount', '400.00');
    }

    #[DataProvider('filterProvider')]
    public function test_filters_limit_programs_and_summary(string $filter, string $column): void
    {
        $match = $this->program();
        $other = $this->program(['annual_goal_id' => AnnualGoal::factory()->create(['year' => 2030])->id]);
        $this->disbursements($this->campaign($match), ['disbursed' => 100]);
        $this->disbursements($this->campaign($other), ['disbursed' => 300]);
        $value = $column === 'year' ? 2026 : $match->{$column};

        $this->fetch("/api/v1/program-monitoring?filter[{$filter}]={$value}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $match->id)
            ->assertJsonPath('meta.summary.disbursed_amount', '100.00');
    }

    public static function filterProvider(): array
    {
        return [
            'year' => ['year', 'year'],
            'cluster' => ['cluster_id', 'cluster_id'],
            'field' => ['field_id', 'field_id'],
            'search by code' => ['search', 'program_code'],
        ];
    }

    public function test_organization_unit_filter_includes_descendant_units(): void
    {
        $this->program();
        $outlet = $this->program(['organization_unit_id' => $this->outletUnit(0)->id]);

        $this->fetch('/api/v1/program-monitoring?filter[organization_unit_id]='.$this->provinceA['unit']->id)
            ->assertOk()->assertJsonPath('meta.total', 2);

        $this->fetch('/api/v1/program-monitoring?filter[organization_unit_id]='.$this->outletUnit(0)->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $outlet->id);
    }

    public function test_programs_outside_user_scope_are_excluded_from_list_and_summary(): void
    {
        $provinceB = $this->createProvinceWithOutlets();
        $foreign = $this->program(['organization_unit_id' => $provinceB['unit']->id]);
        $this->disbursements($this->campaign($foreign), ['disbursed' => 999]);

        foreach (['', '?filter[organization_unit_id]='.$provinceB['unit']->id] as $query) {
            $this->fetch('/api/v1/program-monitoring'.$query)
                ->assertOk()
                ->assertJsonPath('meta.total', 0)
                ->assertJsonPath('meta.summary.disbursed_amount', '0.00');
        }

        $this->fetch("/api/v1/program-monitoring/{$foreign->id}/campaigns")->assertForbidden();
    }

    public function test_campaign_rollup_returns_totals_per_campaign(): void
    {
        $program = $this->program();
        $first = $this->campaign($program);
        $second = $this->campaign($program);
        $this->disbursements($first, ['approved' => 30, 'disbursed' => 70]);
        $this->campaign($this->program());

        $response = $this->fetch("/api/v1/program-monitoring/{$program->id}/campaigns");

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'program-campaign-monitorings')
            ->assertJsonPath('data.0.id', (string) $second->id)
            ->assertJsonPath('data.0.attributes.submitted_amount', '0.00')
            ->assertJsonPath('data.1.id', (string) $first->id)
            ->assertJsonPath('data.1.attributes.approved_amount', '100.00')
            ->assertJsonPath('data.1.attributes.disbursed_amount', '70.00');
        $this->assertEquals(7, $response->json('data.1.attributes.goal_achievement_percentage'));

        $this->recordApiExample('v1', 'Program Monitoring', 'List Program Campaign Monitoring', 'GET', '/api/v1/program-monitoring/{id}/campaigns', $response);
    }

    #[DataProvider('incompletePermissionProvider')]
    public function test_both_program_and_disbursement_view_permissions_are_required(array $permissions): void
    {
        $user = $this->userWithProvinceScope($this->provinceA['unit'], $permissions);
        $program = $this->program();

        $this->fetch('/api/v1/program-monitoring', $user)->assertForbidden();
        $this->fetch("/api/v1/program-monitoring/{$program->id}/campaigns", $user)->assertForbidden();
    }

    public static function incompletePermissionProvider(): array
    {
        return [
            'program only' => [['program.view']],
            'disbursement only' => [['program-disbursement.view']],
        ];
    }

    public function test_guest_is_unauthorized(): void
    {
        $this->getJson('/api/v1/program-monitoring', ['Accept' => self::MEDIA_TYPE])->assertUnauthorized();
    }
}
