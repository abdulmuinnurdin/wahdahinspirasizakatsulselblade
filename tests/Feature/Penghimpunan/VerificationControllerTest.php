<?php

namespace Tests\Feature\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Halaman Penghimpunan › Keuangan › Verifikasi Keuangan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-09). */
class VerificationControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const PERMISSIONS = ['donation-transaction.view', 'donation-transaction.verify'];

    private User $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        // Halaman detail memeriksa beberapa permission sekaligus: semua baris permission harus ada.
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->buildPenghimpunanUnits();
        $this->verifier = $this->unitUser($this->units['outletA'], self::PERMISSIONS);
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

    public function test_verification_page_renders_with_sidebar_menu_and_fixed_filters(): void
    {
        $this->actingAs($this->verifier)
            ->get(route('penghimpunan.verifications.index'))
            ->assertOk()
            ->assertSee(__('penghimpunan.verifications.list_title'))
            ->assertSee(route('penghimpunan.verifications.index'))
            ->assertSee('id="vrf-filters"', false)
            ->assertSee('/donation-transactions/verifications')
            ->assertDontSee('data-filter="verification"', false)
            ->assertDontSee('data-filter="status"', false);
    }

    public function test_verification_page_and_menu_require_verify_permission(): void
    {
        $recorder = $this->unitUser($this->units['outletA'], ['donation-transaction.view', 'donation-transaction.create']);

        $this->actingAs($recorder)->get(route('penghimpunan.verifications.index'))->assertForbidden();
        $this->actingAs($recorder)
            ->get(route('penghimpunan.program-transactions.index'))
            ->assertOk()
            ->assertDontSee(route('penghimpunan.verifications.index'));
    }

    public function test_detail_page_offers_verify_button_only_to_eligible_verifier(): void
    {
        $other = $this->transactionIn('outletA');
        $own = $this->transactionIn('outletA', ['recorded_by' => $this->verifier->id]);
        $viewer = $this->unitUser($this->units['outletA'], ['donation-transaction.view']);

        $this->actingAs($this->verifier)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $other->encryptedRouteKey()]))
            ->assertOk()
            ->assertViewHas('canVerify', true)
            ->assertSee('id="dt-verify"', false);
        $this->actingAs($this->verifier)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $own->encryptedRouteKey()]))
            ->assertViewHas('canVerify', false)
            ->assertDontSee('id="dt-verify"', false);
        $this->actingAs($viewer)
            ->get(route('penghimpunan.program-transactions.show', ['donationTransaction' => $other->encryptedRouteKey()]))
            ->assertViewHas('canVerify', false);
    }
}
