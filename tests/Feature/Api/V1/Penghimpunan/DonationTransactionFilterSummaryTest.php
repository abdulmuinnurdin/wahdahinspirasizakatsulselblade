<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Filter & ringkasan total transaksi (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-08, Q31, BR-PHM-31). */
class DonationTransactionFilterSummaryTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['donation-transaction.view', 'donation-transaction.create', 'donatur.view'];

    private User $recorder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->recorder = $this->unitUser($this->units['outletA'], self::PERMISSIONS);
    }

    private function fetch(string $uri, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->recorder, 'sanctum')->getJson($uri, ['Accept' => self::MEDIA_TYPE]);
    }

    private function transactionIn(string $unitKey, array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units[$unitKey]->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'payment_method_id' => $this->cashMethod()->id,
            ...$attributes,
        ]);
    }

    /** @return array<int, string> */
    private function listedIds(string $query, ?User $user = null): array
    {
        return collect($this->fetch('/api/v1/donation-transactions?'.$query, $user)->assertOk()->json('data'))
            ->pluck('id')
            ->sort()
            ->values()
            ->all();
    }

    /* ---------- Filter ---------- */

    public function test_list_filters_by_received_date_range(): void
    {
        $this->transactionIn('outletA', ['received_date' => '2026-11-30']);
        $inside = $this->transactionIn('outletA', ['received_date' => '2026-12-01']);
        $edge = $this->transactionIn('outletA', ['received_date' => '2026-12-10']);
        $this->transactionIn('outletA', ['received_date' => '2026-12-11']);

        $this->assertSame(
            collect([$inside->id, $edge->id])->map(fn ($id) => (string) $id)->sort()->values()->all(),
            $this->listedIds('filter[date_from]=2026-12-01&filter[date_to]=2026-12-10'),
        );
    }

    public function test_unit_filter_includes_units_below_and_stays_within_scope(): void
    {
        $outletA = $this->transactionIn('outletA');
        $outletB = $this->transactionIn('outletB');
        $this->transactionIn('country');
        $provinceUser = $this->userWithProvinceScope($this->units['province'], self::PERMISSIONS);

        $this->assertSame([(string) $outletA->id], $this->listedIds('filter[organization_unit_id]='.$this->units['outletA']->id, $provinceUser));
        $this->assertCount(2, $this->listedIds('filter[organization_unit_id]='.$this->units['province']->id, $provinceUser));
        // Unit di atas scope tidak membuka transaksi di luar scope: hanya yang dalam scope.
        $this->assertCount(2, $this->listedIds('filter[organization_unit_id]='.$this->units['country']->id, $provinceUser));
        // Gerai sejajar di luar scope → kosong, bukan bocor.
        $this->assertSame([], $this->listedIds('filter[organization_unit_id]='.$this->units['outletB']->id));
        $this->assertNotContains((string) $outletB->id, $this->listedIds(''));
    }

    public function test_list_filters_by_fund_type_campaign_program_and_unrestricted_fund(): void
    {
        $campaign = $this->campaignFor($this->units['country']);
        $infaq = $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED);
        $withCampaign = $this->transactionIn('outletA', ['campaign_id' => $campaign->id, 'donatur_category_id' => $infaq->id]);
        $unrestricted = $this->transactionIn('outletA');

        $this->assertSame([(string) $withCampaign->id], $this->listedIds('filter[donatur_category_id]='.$infaq->id));
        $this->assertSame([(string) $withCampaign->id], $this->listedIds('filter[campaign_id]='.$campaign->id));
        $this->assertSame([(string) $withCampaign->id], $this->listedIds('filter[program_id]='.$campaign->program_id));
        $this->assertSame([(string) $unrestricted->id], $this->listedIds('filter[campaign_id]=none'));
    }

    public function test_list_filters_by_payment_method_and_receiving_account(): void
    {
        $method = PaymentMethod::factory()->ewallet()->create();
        $account = ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $this->units['outletA']->id]);
        $transfer = $this->transactionIn('outletA', ['payment_method_id' => $method->id, 'receiving_account_id' => $account->id]);
        $this->transactionIn('outletA');

        $this->assertSame([(string) $transfer->id], $this->listedIds('filter[payment_method_id]='.$method->id));
        $this->assertSame([(string) $transfer->id], $this->listedIds('filter[receiving_account_id]='.$account->id));
    }

    public function test_list_filters_by_verification_and_multiple_statuses(): void
    {
        $verified = $this->transactionIn('outletA', ['verified_at' => now(), 'verified_by' => User::factory()->create()->id]);
        $requested = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);
        $cancelled = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCELLED]);

        $this->assertSame([(string) $verified->id], $this->listedIds('filter[verification]=verified'));
        $this->assertCount(2, $this->listedIds('filter[verification]=unverified'));
        $this->assertSame(
            collect([$verified->id, $requested->id])->map(fn ($id) => (string) $id)->sort()->values()->all(),
            $this->listedIds('filter[status]=success,cancel_requested'),
        );
        $this->assertSame([(string) $cancelled->id], $this->listedIds('filter[status]=cancelled'));
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        foreach ([
            'filter[verification]=maybe',
            'filter[status]=success,deleted',
            'filter[date_from]=2026-13-01',
            'filter[date_to]=kemarin',
        ] as $query) {
            $this->fetch('/api/v1/donation-transactions?'.$query)->assertStatus(400);
            $this->fetch('/api/v1/donation-transactions/summary?'.$query)->assertStatus(400);
        }
    }

    /* ---------- Ringkasan ---------- */

    public function test_summary_totals_follow_br_phm_31_and_scope(): void
    {
        $method = PaymentMethod::factory()->ewallet()->create();
        $infaq = $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED);
        $this->transactionIn('outletA', ['amount' => 100000, 'verified_at' => now(), 'verified_by' => User::factory()->create()->id]);
        $this->transactionIn('outletA', ['amount' => 50000, 'status' => DonationTransaction::STATUS_CANCEL_REQUESTED, 'payment_method_id' => $method->id, 'donatur_category_id' => $infaq->id]);
        $this->transactionIn('outletA', ['amount' => 25000, 'status' => DonationTransaction::STATUS_CANCELLED]);
        // Terverifikasi lalu dibatalkan: masuk Dibatalkan, tidak masuk Terverifikasi.
        $this->transactionIn('outletA', ['amount' => 5000, 'status' => DonationTransaction::STATUS_CANCELLED, 'verified_at' => now(), 'verified_by' => User::factory()->create()->id]);
        // Gerai sejajar: di luar scope.
        $this->transactionIn('outletB', ['amount' => 999000]);

        $response = $this->fetch('/api/v1/donation-transactions/summary');

        $response->assertOk()
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonMissingPath('data')
            ->assertJsonPath('meta.summary.transaction_count', 4)
            ->assertJsonPath('meta.summary.success.count', 2)
            ->assertJsonPath('meta.summary.success.amount', '150000.00')
            ->assertJsonPath('meta.summary.success.amount_formatted', 'Rp. 150.000,-')
            ->assertJsonPath('meta.summary.verified.count', 1)
            ->assertJsonPath('meta.summary.verified.amount', '100000.00')
            ->assertJsonPath('meta.summary.cancelled.count', 2)
            ->assertJsonPath('meta.summary.cancelled.amount', '30000.00')
            ->assertJsonPath('meta.summary.by_fund_type.0.name', $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->name)
            ->assertJsonPath('meta.summary.by_fund_type.0.amount', '100000.00')
            ->assertJsonPath('meta.summary.by_fund_type.1.id', (string) $infaq->id)
            ->assertJsonPath('meta.summary.by_fund_type.1.amount', '50000.00')
            ->assertJsonPath('meta.summary.by_payment_method.0.name', PaymentMethod::CASH_NAME)
            ->assertJsonPath('meta.summary.by_payment_method.1.id', (string) $method->id)
            ->assertJsonCount(2, 'meta.summary.by_payment_method');

        $this->recordApiExample('v1', 'Donation Transactions', 'Donation Transaction Summary', 'GET', '/api/v1/donation-transactions/summary', $response);
    }

    public function test_summary_follows_filters(): void
    {
        $this->transactionIn('outletA', ['amount' => 100000, 'received_date' => '2026-12-01']);
        $this->transactionIn('outletA', ['amount' => 40000, 'received_date' => '2026-12-20']);

        $this->fetch('/api/v1/donation-transactions/summary?filter[date_from]=2026-12-15')
            ->assertOk()
            ->assertJsonPath('meta.summary.transaction_count', 1)
            ->assertJsonPath('meta.summary.success.amount', '40000.00');
    }

    public function test_summary_of_empty_result_is_zero(): void
    {
        $this->fetch('/api/v1/donation-transactions/summary')
            ->assertOk()
            ->assertJsonPath('meta.summary.transaction_count', 0)
            ->assertJsonPath('meta.summary.success.count', 0)
            ->assertJsonPath('meta.summary.success.amount', '0.00')
            ->assertJsonPath('meta.summary.by_fund_type', []);
    }

    public function test_summary_requires_view_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->unitUser($this->units['outletA'], ['donatur.view']);

        $this->getJson('/api/v1/donation-transactions/summary', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
        $this->fetch('/api/v1/donation-transactions/summary', $user)->assertStatus(403);
    }

    /* ---------- Komponen Blade ---------- */

    public function test_list_page_renders_filter_component_with_scoped_options(): void
    {
        $siblingRecorder = User::factory()->create(['name' => 'Pencatat Gerai Sebelah']);
        $ownRecorder = User::factory()->create(['name' => 'Pencatat Gerai Sendiri']);
        $this->transactionIn('outletB', ['recorded_by' => $siblingRecorder->id]);
        $this->transactionIn('outletA', ['recorded_by' => $ownRecorder->id]);

        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.index'))
            ->assertOk()
            ->assertSee('id="trx-filters"', false)
            ->assertSee('/api/v1/donation-transactions/summary')
            ->assertSee(__('penghimpunan.transaction_filters.summary_success'))
            ->assertSee('Pencatat Gerai Sendiri')
            ->assertDontSee('Pencatat Gerai Sebelah')
            ->assertSee($this->units['outletA']->name)
            ->assertDontSee('data-filter="source"', false);
    }
}
