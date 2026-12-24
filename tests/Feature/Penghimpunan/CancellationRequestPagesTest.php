<?php

namespace Tests\Feature\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Halaman Pengajuan Batal dan blok aksinya di Detail transaksi (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-09). */
class CancellationRequestPagesTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private User $recorder;

    private User $decider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildPenghimpunanUnits();
        $this->recorder = $this->unitUser($this->units['outletA'], ['donation-transaction.view', 'donation-transaction.create']);
        $this->decider = $this->userWithProvinceScope($this->units['province'], ['donation-transaction.view', 'donation-transaction.cancel-decide']);
    }

    private function transaction(array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'payment_method_id' => $this->cashMethod()->id,
            'recorded_by' => $this->recorder->id,
            ...$attributes,
        ]);
    }

    private function showUrl(DonationTransaction $transaction): string
    {
        return route('penghimpunan.program-transactions.show', ['donationTransaction' => $transaction->encryptedRouteKey()]);
    }

    public function test_queue_page_renders_for_decider_with_sidebar_menu(): void
    {
        $this->actingAs($this->decider)
            ->get(route('penghimpunan.cancellation-requests.index'))
            ->assertOk()
            ->assertSee(__('penghimpunan.cancellations.subtitle'))
            ->assertSee(route('penghimpunan.cancellation-requests.index'))
            ->assertSee('/donation-transaction-cancellations', false);
    }

    public function test_queue_page_requires_decide_permission(): void
    {
        $this->actingAs($this->recorder)->get(route('penghimpunan.cancellation-requests.index'))->assertForbidden();

        $this->actingAs($this->recorder)
            ->get(route('penghimpunan.program-transactions.index'))
            ->assertOk()
            ->assertDontSee(route('penghimpunan.cancellation-requests.index'));
    }

    public function test_recorder_sees_request_form_but_not_decision_form(): void
    {
        $this->actingAs($this->recorder)
            ->get($this->showUrl($this->transaction()))
            ->assertOk()
            ->assertSee('id="dt-cancel-request-modal"', false)
            ->assertSee(__('penghimpunan.cancellations.request_label'))
            ->assertDontSee('id="dt-cancel-decision-modal"', false);
    }

    public function test_decider_sees_decision_form_but_not_request_form(): void
    {
        $this->actingAs($this->decider)
            ->get($this->showUrl($this->transaction()))
            ->assertOk()
            ->assertSee('id="dt-cancel-decision-modal"', false)
            ->assertDontSee('id="dt-cancel-request-modal"', false);
    }

    public function test_viewer_of_other_users_transaction_gets_no_cancel_forms(): void
    {
        $viewer = $this->unitUser($this->units['outletA'], ['donation-transaction.view']);

        $this->actingAs($viewer)
            ->get($this->showUrl($this->transaction()))
            ->assertOk()
            ->assertDontSee('id="dt-cancel-request-modal"', false)
            ->assertDontSee('id="dt-cancel-decision-modal"', false);
    }
}
