<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * Tab Donasi di Detail Donatur (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-07,
 * BR-PHM-16): list + ringkasan dengan filter donatur_id memuat Transaksi Program dan
 * Transaksi Zisco dari pundi milik Donatur, tanpa isi Kotak Amal yang dititipkan di Donatur itu.
 */
class DonaturDonationHistoryTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private User $viewer;

    private Donatur $donatur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->viewer = $this->unitUser($this->units['outletA'], ['donation-transaction.view', 'donatur.view']);
        $this->donatur = $this->donaturIn(0);
    }

    private function fetch(string $uri, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->viewer, 'sanctum')->getJson($uri, ['Accept' => self::MEDIA_TYPE]);
    }

    private function transaction(array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_id' => $this->donatur->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            ...$attributes,
        ]);
    }

    private function ziscoTransaction(ZiscoContainer $container, array $attributes = []): DonationTransaction
    {
        return $this->transaction([
            'source' => DonationTransaction::SOURCE_ZISCO,
            'zisco_container_id' => $container->id,
            // BR-PHM-16: pundi → donatur_id pemilik pundi; Kotak Amal → kosong.
            'donatur_id' => $container->type === ZiscoContainer::TYPE_PUNDI ? $container->donatur_id : null,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED)->id,
            ...$attributes,
        ]);
    }

    private function container(string $type): ZiscoContainer
    {
        $factory = ZiscoContainer::factory();

        return ($type === ZiscoContainer::TYPE_KOTAK_AMAL ? $factory->kotakAmal() : $factory)->create([
            'donatur_id' => $this->donatur->id,
            'organization_unit_id' => $this->units['outletA']->id,
        ]);
    }

    /** @return array<int, string> */
    private function historyIds(?User $user = null): array
    {
        return collect($this->fetch('/api/v1/donation-transactions?filter[donatur_id]='.$this->donatur->id, $user)->assertOk()->json('data'))
            ->pluck('id')
            ->sort()
            ->values()
            ->all();
    }

    /** @param  array<int, DonationTransaction>  $transactions */
    private function idsOf(array $transactions): array
    {
        return collect($transactions)->map(fn (DonationTransaction $t) => (string) $t->id)->sort()->values()->all();
    }

    public function test_history_lists_program_and_pundi_transactions_of_the_donatur(): void
    {
        $program = $this->transaction();
        $pundi = $this->ziscoTransaction($this->container(ZiscoContainer::TYPE_PUNDI));
        $this->transaction(['donatur_id' => $this->donaturIn(0)->id]);

        $this->assertSame($this->idsOf([$program, $pundi]), $this->historyIds());
    }

    public function test_history_excludes_kotak_amal_placed_at_the_donatur(): void
    {
        $program = $this->transaction(['amount' => 100000]);
        $this->ziscoTransaction($this->container(ZiscoContainer::TYPE_KOTAK_AMAL), ['amount' => 900000]);

        $this->assertSame($this->idsOf([$program]), $this->historyIds());
        $this->fetch('/api/v1/donation-transactions/summary?filter[donatur_id]='.$this->donatur->id)
            ->assertOk()
            ->assertJsonPath('meta.summary.transaction_count', 1)
            ->assertJsonPath('meta.summary.success.amount', '100000.00');
    }

    public function test_history_keeps_cancelled_transactions_but_summary_counts_them_separately(): void
    {
        $success = $this->transaction(['amount' => 150000]);
        $requested = $this->transaction(['amount' => 50000, 'status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);
        $cancelled = $this->transaction(['amount' => 70000, 'status' => DonationTransaction::STATUS_CANCELLED]);

        $this->assertSame($this->idsOf([$success, $requested, $cancelled]), $this->historyIds());
        $this->fetch('/api/v1/donation-transactions/summary?filter[donatur_id]='.$this->donatur->id)
            ->assertOk()
            ->assertJsonPath('meta.summary.success.count', 2)
            ->assertJsonPath('meta.summary.success.amount', '200000.00')
            ->assertJsonPath('meta.summary.cancelled.count', 1)
            ->assertJsonPath('meta.summary.cancelled.amount', '70000.00');
    }

    public function test_history_shows_donatur_name_with_anonymous_marker(): void
    {
        $anonymous = $this->transaction(['is_anonymous' => true]);

        $response = $this->fetch('/api/v1/donation-transactions?filter[donatur_id]='.$this->donatur->id)->assertOk();

        $response->assertJsonPath('data.0.id', (string) $anonymous->id)
            ->assertJsonPath('data.0.attributes.is_anonymous', true);
        $donatur = collect($response->json('included'))->firstWhere('type', 'donaturs');
        $this->assertSame($this->donatur->name, $donatur['attributes']['name']);
    }

    public function test_history_only_contains_transactions_within_user_unit_scope(): void
    {
        $inside = $this->transaction();
        $outside = $this->transaction(['organization_unit_id' => $this->units['outletB']->id]);
        $provinceViewer = $this->unitUser($this->units['province'], ['donation-transaction.view']);

        $this->assertSame($this->idsOf([$inside]), $this->historyIds());
        $this->assertSame($this->idsOf([$inside, $outside]), $this->historyIds($provinceViewer));
    }

    public function test_history_requires_donation_transaction_view_permission(): void
    {
        $this->transaction();
        $denied = $this->unitUser($this->units['outletA'], ['donatur.view']);

        $this->fetch('/api/v1/donation-transactions?filter[donatur_id]='.$this->donatur->id, $denied)->assertForbidden();
        $this->fetch('/api/v1/donation-transactions/summary?filter[donatur_id]='.$this->donatur->id, $denied)->assertForbidden();
    }
}
