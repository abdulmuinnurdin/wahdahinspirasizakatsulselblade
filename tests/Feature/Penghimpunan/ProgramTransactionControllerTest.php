<?php

namespace Tests\Feature\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Halaman Penghimpunan › CRM › Donasi Program (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-06). */
class ProgramTransactionControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const PERMISSIONS = ['donation-transaction.view', 'donation-transaction.create', 'donatur.view'];

    private User $recorder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildPenghimpunanUnits();
        // Halaman create mengecek DonaturPolicy::create (tombol Tambah Donatur cepat).
        Permission::findOrCreate('donatur.create', 'web');
        $this->recorder = $this->unitUser($this->units['outletA'], self::PERMISSIONS);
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

    public function test_index_page_renders_with_sidebar_menu(): void
    {
        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.index'))
            ->assertOk()
            ->assertSee(__('penghimpunan.program_transactions.menu'))
            ->assertSee(route('penghimpunan.program-transactions.create'));
    }

    public function test_create_page_defaults_to_active_assignment_unit(): void
    {
        $response = $this->actingAs($this->recorder)->get(route('penghimpunan.program-transactions.create'));

        $response->assertOk()
            ->assertViewHas('defaultUnitId', $this->units['outletA']->id)
            ->assertSee(__('penghimpunan.program_transactions.save_again_label'));
    }

    public function test_create_page_keeps_prefill_for_save_and_record_again(): void
    {
        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.create', [
                'donatur_id' => 12, 'received_date' => '2026-12-01', 'payment_method_id' => 3, 'receiving_account_id' => 'x',
            ]))
            ->assertOk()
            ->assertViewHas('prefill', fn (array $prefill) => $prefill['donatur_id'] === 12
                && $prefill['received_date'] === '2026-12-01'
                && $prefill['payment_method_id'] === 3
                && $prefill['receiving_account_id'] === null);
    }

    public function test_create_page_requires_create_permission(): void
    {
        $viewer = $this->unitUser($this->units['outletA'], ['donation-transaction.view']);

        $this->actingAs($viewer)->get(route('penghimpunan.program-transactions.create'))->assertForbidden();
    }

    public function test_show_page_uses_encrypted_token(): void
    {
        $transaction = $this->transactionIn('outletA');

        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $transaction->encryptedRouteKey()]))
            ->assertOk()
            ->assertSee($transaction->transaction_number);

        $this->actingAs($this->recorder)
            ->get('/penghimpunan/program-transactions/'.$transaction->id)
            ->assertNotFound();
    }

    public function test_show_page_offers_receipt_download(): void
    {
        $transaction = $this->transactionIn('outletA');

        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $transaction->encryptedRouteKey()]))
            ->assertOk()
            ->assertSee('id="dt-receipt"', false)
            ->assertSee(__('penghimpunan.receipt.download_label'))
            ->assertSee("'/receipt'", false);
    }

    public function test_show_page_of_sibling_outlet_is_forbidden(): void
    {
        $transaction = $this->transactionIn('outletB');

        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $transaction->encryptedRouteKey()]))
            ->assertForbidden();
    }

    public function test_show_page_offers_proof_upload_only_to_recorder(): void
    {
        $own = $this->transactionIn('outletA', ['recorded_by' => $this->recorder->id]);
        $other = $this->transactionIn('outletA');

        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $own->encryptedRouteKey()]))
            ->assertViewHas('canAttachProof', true);
        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $other->encryptedRouteKey()]))
            ->assertViewHas('canAttachProof', false);
    }
}
