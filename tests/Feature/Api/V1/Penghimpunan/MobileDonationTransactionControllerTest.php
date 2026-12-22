<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\RecordsApiExamples;
use Tests\TestCase;

/** API Android Transaksi Program (.prd/feature/22-penghimpunan-transaksi.md FR-PHM-11 butir 4–5). */
class MobileDonationTransactionControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RecordsApiExamples, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['donation-transaction.view', 'donation-transaction.create', 'donatur.view'];

    private User $recorder;

    private Donatur $donatur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->recorder = $this->unitUser($this->units['outletA'], self::PERMISSIONS);
        $this->donatur = $this->donaturIn(0);
    }

    private function fetch(string $uri, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->recorder, 'sanctum')->getJson($uri, ['Accept' => self::MEDIA_TYPE]);
    }

    private function transaction(array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_id' => $this->donatur->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'payment_method_id' => $this->cashMethod()->id,
            'recorded_by' => $this->recorder->id,
            ...$attributes,
        ]);
    }

    private function verify(DonationTransaction $transaction): DonationTransaction
    {
        $transaction->forceFill(['verified_at' => now(), 'verified_by' => User::factory()->create()->id])->save();

        return $transaction;
    }

    private function ids(TestResponse $response): array
    {
        return collect($response->json('data'))->pluck('id')->sort()->values()->all();
    }

    /* ---------- Transaksi saya ---------- */

    public function test_guest_cannot_list_my_transactions(): void
    {
        $this->getJson('/api/v1/donation-transactions/mine', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_user_without_view_permission_cannot_list_my_transactions(): void
    {
        $user = $this->unitUser($this->units['outletA'], ['donation-transaction.create']);

        $this->fetch('/api/v1/donation-transactions/mine', $user)->assertStatus(403);
    }

    public function test_lists_only_transactions_recorded_by_current_user_with_summary(): void
    {
        $mine = $this->transaction(['amount' => 150000, 'received_date' => '2026-12-20']);
        $this->verify($this->transaction(['amount' => 50000, 'received_date' => '2026-12-21']));
        $this->transaction(['amount' => 70000, 'status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);
        $this->verify($this->transaction(['amount' => 30000, 'status' => DonationTransaction::STATUS_CANCELLED]));
        $colleague = $this->unitUser($this->units['outletA'], self::PERMISSIONS);
        $this->transaction(['amount' => 999000, 'recorded_by' => $colleague->id]);

        $response = $this->fetch('/api/v1/donation-transactions/mine');

        $response->assertOk()
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.type', 'donation-transactions')
            ->assertJsonPath('meta.summary.success.count', 3)
            ->assertJsonPath('meta.summary.success.amount', '270000.00')
            ->assertJsonPath('meta.summary.success.amount_formatted', 'Rp. 270.000,-')
            ->assertJsonPath('meta.summary.verified.count', 1)
            ->assertJsonPath('meta.summary.verified.amount', '50000.00')
            ->assertJsonPath('meta.summary.cancelled.count', 1)
            ->assertJsonPath('meta.summary.cancelled.amount', '30000.00');
        $this->assertContains((string) $mine->id, $this->ids($response));
        $this->assertContains('donaturs', collect($response->json('included'))->pluck('type')->all());

        $this->recordApiExample('v1', 'Donation Transactions', 'List My Transactions (Android)', 'GET', '/api/v1/donation-transactions/mine', $response);
    }

    public function test_my_transactions_exclude_units_outside_current_scope(): void
    {
        $this->transaction(['organization_unit_id' => $this->units['outletB']->id]);

        $this->fetch('/api/v1/donation-transactions/mine')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.summary.success.count', 0)
            ->assertJsonPath('meta.summary.success.amount', '0.00');
    }

    public function test_filters_follow_fr_phm_08_and_summary_follows_filters(): void
    {
        $method = PaymentMethod::factory()->create(['group' => PaymentMethod::GROUP_BANK_TRANSFER, 'is_active' => true]);
        $account = ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $this->units['outletA']->id]);
        $campaign = $this->campaignFor($this->units['country']);
        $infaq = $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED);

        $match = $this->verify($this->transaction([
            'amount' => 200000,
            'received_date' => '2026-12-10',
            'campaign_id' => $campaign->id,
            'donatur_category_id' => $infaq->id,
            'payment_method_id' => $method->id,
            'receiving_account_id' => $account->id,
        ]));
        $this->transaction(['received_date' => '2026-12-10']);
        $this->transaction(['received_date' => '2026-11-30', 'campaign_id' => $campaign->id, 'donatur_category_id' => $infaq->id]);

        $query = http_build_query(['filter' => [
            'received_date_from' => '2026-12-01',
            'received_date_to' => '2026-12-15',
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_category_id' => $infaq->id,
            'campaign_id' => $campaign->id,
            'payment_method_id' => $method->id,
            'status' => 'success',
            'verified' => 'true',
            'source' => 'program',
        ]]);

        $this->fetch('/api/v1/donation-transactions/mine?'.$query)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $match->id)
            ->assertJsonPath('meta.summary.success.amount', '200000.00')
            ->assertJsonPath('meta.summary.verified.amount', '200000.00');
    }

    public function test_unverified_filter_returns_only_unverified_transactions(): void
    {
        $this->verify($this->transaction());
        $unverified = $this->transaction();

        $this->fetch('/api/v1/donation-transactions/mine?filter[verified]=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $unverified->id);
    }

    public function test_search_matches_transaction_number(): void
    {
        $target = $this->transaction(['transaction_number' => 'TRX-202612-000777']);
        $this->transaction(['transaction_number' => 'TRX-202612-000001']);

        $this->fetch('/api/v1/donation-transactions/mine?filter[search]=000777')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $target->id);
    }

    public function test_invalid_filter_values_are_rejected_with_400(): void
    {
        foreach ([
            'filter[status]=deleted',
            'filter[verified]=maybe',
            'filter[received_date_from]=2026-02-30',
            'filter[received_date_to]=22-12-2026',
            'filter[campaign_id]=abc',
            'filter[source]=other',
        ] as $query) {
            $this->fetch('/api/v1/donation-transactions/mine?'.$query)->assertStatus(400);
        }
    }

    public function test_my_transactions_are_paginated(): void
    {
        foreach (range(1, 3) as $day) {
            $this->transaction(['received_date' => "2026-12-0{$day}"]);
        }

        $this->fetch('/api/v1/donation-transactions/mine?page[size]=2&page[number]=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.summary.success.count', 3);
    }

    public function test_my_transactions_endpoint_is_rate_limited(): void
    {
        config(['rate-limit.api_mobile.max_attempts' => 2]);

        $this->fetch('/api/v1/donation-transactions/mine')->assertOk();
        $this->fetch('/api/v1/donation-transactions/mine')->assertOk();
        $this->fetch('/api/v1/donation-transactions/mine')->assertStatus(429);
    }

    /* ---------- Lookup Metode & Rekening ---------- */

    public function test_payment_options_list_active_methods_and_usable_accounts_for_recording_unit(): void
    {
        $cash = $this->cashMethod();
        $transfer = PaymentMethod::factory()->create(['group' => PaymentMethod::GROUP_BANK_TRANSFER, 'name' => 'Transfer BSI', 'is_active' => true]);
        $inactiveMethod = PaymentMethod::factory()->create(['group' => PaymentMethod::GROUP_BANK_TRANSFER, 'name' => 'Transfer Lama', 'is_active' => false]);
        $own = ReceivingAccount::factory()->create(['payment_method_id' => $transfer->id, 'organization_unit_id' => $this->units['outletA']->id]);
        $central = ReceivingAccount::factory()->create(['payment_method_id' => $transfer->id, 'organization_unit_id' => $this->units['country']->id]);
        $sibling = ReceivingAccount::factory()->create(['payment_method_id' => $transfer->id, 'organization_unit_id' => $this->units['outletB']->id]);
        $inactive = ReceivingAccount::factory()->create(['payment_method_id' => $transfer->id, 'organization_unit_id' => $this->units['outletA']->id, 'is_active' => false]);
        $onInactiveMethod = ReceivingAccount::factory()->create(['payment_method_id' => $inactiveMethod->id, 'organization_unit_id' => $this->units['outletA']->id]);

        $response = $this->fetch('/api/v1/donation-transactions/payment-options');

        $response->assertOk()
            ->assertJsonPath('meta.organization_unit_id', $this->units['outletA']->id)
            ->assertJsonPath('data.0.id', (string) $cash->id)
            ->assertJsonPath('data.0.attributes.requires_receiving_account', false)
            ->assertJsonPath('data.0.relationships.receiving-accounts.data', []);

        $methods = collect($response->json('data'))->keyBy('id');
        $this->assertFalse($methods->has((string) $inactiveMethod->id));
        $this->assertTrue($methods[(string) $transfer->id]['attributes']['requires_receiving_account']);
        $this->assertEqualsCanonicalizing(
            [(string) $own->id, (string) $central->id],
            collect($methods[(string) $transfer->id]['relationships']['receiving-accounts']['data'])->pluck('id')->all(),
        );

        $includedAccounts = collect($response->json('included'))->where('type', 'receiving-accounts')->pluck('id')->all();
        $this->assertEqualsCanonicalizing([(string) $own->id, (string) $central->id], $includedAccounts);
        foreach ([$sibling, $inactive, $onInactiveMethod] as $hidden) {
            $this->assertNotContains((string) $hidden->id, $includedAccounts);
        }

        $this->recordApiExample('v1', 'Donation Transactions', 'Payment Options (Android)', 'GET', '/api/v1/donation-transactions/payment-options', $response);
    }

    public function test_payment_options_do_not_require_master_data_permissions(): void
    {
        $amil = $this->unitUser($this->units['outletA'], ['donation-transaction.create']);

        $this->fetch('/api/v1/donation-transactions/payment-options', $amil)->assertOk();
    }

    public function test_payment_options_require_create_permission(): void
    {
        $viewer = $this->unitUser($this->units['outletA'], ['donation-transaction.view']);

        $this->fetch('/api/v1/donation-transactions/payment-options', $viewer)->assertStatus(403);
    }

    public function test_payment_options_reject_unit_outside_scope(): void
    {
        $this->fetch('/api/v1/donation-transactions/payment-options?filter[organization_unit_id]='.$this->units['outletB']->id)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/filter/organization_unit_id');
    }

    public function test_payment_options_require_unit_when_user_has_no_active_assignment(): void
    {
        $user = $this->unitUser($this->units['outletA'], ['donation-transaction.create'], withAssignment: false);

        $this->fetch('/api/v1/donation-transactions/payment-options', $user)->assertStatus(422);
        $this->fetch('/api/v1/donation-transactions/payment-options?filter[organization_unit_id]='.$this->units['outletA']->id, $user)->assertOk();
    }

    /* ---------- Alur Android end-to-end ---------- */

    public function test_android_flow_record_then_list_mine_then_request_cancellation(): void
    {
        $headers = ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE, 'Idempotency-Key' => 'android-trx-1'];
        $payload = ['data' => ['type' => 'donation-transactions', 'attributes' => [
            'donatur_id' => $this->donatur->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'amount' => 125000,
            'received_date' => '2026-12-22',
            'payment_method_id' => $this->cashMethod()->id,
        ]]];

        // Retry dengan Idempotency-Key yang sama (jaringan seluler putus) tidak menggandakan transaksi.
        $first = $this->actingAs($this->recorder, 'sanctum')->postJson('/api/v1/donation-transactions', $payload, $headers)->assertStatus(201);
        $this->actingAs($this->recorder, 'sanctum')->postJson('/api/v1/donation-transactions', $payload, $headers)
            ->assertStatus(201)
            ->assertJsonPath('data.id', $first->json('data.id'));
        $this->assertDatabaseCount('donation_transactions', 1);

        $this->fetch('/api/v1/donation-transactions/mine')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first->json('data.id'))
            ->assertJsonPath('meta.summary.success.amount', '125000.00');

        $this->actingAs($this->recorder, 'sanctum')->postJson(
            '/api/v1/donation-transactions/'.$first->json('data.id').'/cancellations',
            ['data' => ['type' => 'donation-transaction-cancellations', 'attributes' => ['reason' => 'Salah input nominal']]],
            [...$headers, 'Idempotency-Key' => 'android-cancel-1'],
        )->assertStatus(201);

        $this->fetch('/api/v1/donation-transactions/mine?filter[status]=cancel_requested')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.summary.success.amount', '125000.00');
    }

    /* ---------- Cakupan API Android (Q27) ---------- */

    public function test_android_endpoints_expose_no_update_delete_or_decision_routes_for_mine(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/donation-transactions/mine')
                || str_starts_with($route->uri(), 'api/v1/donation-transactions/payment-options'))
            ->flatMap(fn ($route) => $route->methods())
            ->unique()
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing(['GET', 'HEAD'], $uris);
    }
}
