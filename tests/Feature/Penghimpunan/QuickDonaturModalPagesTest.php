<?php

namespace Tests\Feature\Penghimpunan;

use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Modal Tambah Donatur cepat (PRD 22 FR-PHM-06) di form Transaksi Program & Pundi/Kotak. */
class QuickDonaturModalPagesTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const TRANSACTION_PERMISSIONS = ['donation-transaction.view', 'donation-transaction.create', 'donatur.view'];

    private const ZISCO_PERMISSIONS = ['zisco-container.view', 'zisco-container.create', 'zisco-container.update'];

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('donatur.create', 'web');
    }

    public function test_transaction_create_page_offers_quick_add_when_user_can_create_donatur(): void
    {
        $user = $this->userWithPermissions([...self::TRANSACTION_PERMISSIONS, 'donatur.create']);

        $this->actingAs($user)->get(route('penghimpunan.program-transactions.create'))
            ->assertOk()
            ->assertSee('id="tx-quick-donatur"', false)
            ->assertSee('id="quick-donatur-modal"', false)
            ->assertSee('/donaturs/quick', false);
    }

    public function test_transaction_create_page_hides_quick_add_without_donatur_create_permission(): void
    {
        $user = $this->userWithPermissions(self::TRANSACTION_PERMISSIONS);

        $this->actingAs($user)->get(route('penghimpunan.program-transactions.create'))
            ->assertOk()
            ->assertDontSee('id="tx-quick-donatur"', false)
            ->assertDontSee('id="quick-donatur-modal"', false);
    }

    public function test_pundi_and_kotak_amal_create_forms_offer_quick_add(): void
    {
        $user = $this->userWithPermissions([...self::ZISCO_PERMISSIONS, 'donatur.create']);

        $this->actingAs($user)->get(route('penghimpunan.pundi.create'))
            ->assertOk()
            ->assertSee('id="md-quick-donatur"', false)
            ->assertSee('id="quick-donatur-modal"', false);

        $this->actingAs($user)->get(route('penghimpunan.kotak-amal.create'))
            ->assertOk()
            ->assertSee('id="md-quick-donatur"', false)
            ->assertSee(__('penghimpunan.quick_donatur.kotak_amal_type_hint'));
    }

    public function test_zisco_create_form_hides_quick_add_without_donatur_create_permission(): void
    {
        $user = $this->userWithPermissions(self::ZISCO_PERMISSIONS);

        $this->actingAs($user)->get(route('penghimpunan.pundi.create'))
            ->assertOk()
            ->assertDontSee('id="md-quick-donatur"', false)
            ->assertDontSee('id="quick-donatur-modal"', false);
    }

    public function test_zisco_edit_form_has_no_quick_add(): void
    {
        $user = $this->userWithPermissions([...self::ZISCO_PERMISSIONS, 'donatur.create']);
        $pundi = ZiscoContainer::factory()->create();

        $this->actingAs($user)->get(route('penghimpunan.pundi.edit', ['ziscoContainer' => $pundi->encryptedRouteKey()]))
            ->assertOk()
            ->assertDontSee('id="quick-donatur-modal"', false);
    }
}
