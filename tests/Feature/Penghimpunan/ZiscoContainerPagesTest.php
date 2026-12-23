<?php

namespace Tests\Feature\Penghimpunan;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Halaman Penghimpunan › Zisco › Pundi Sedekah / Kotak Amal (FR-PHM-03/04). */
class ZiscoContainerPagesTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const PERMISSIONS = ['zisco-container.view', 'zisco-container.create', 'zisco-container.update', 'zisco-container.manage'];

    protected function setUp(): void
    {
        parent::setUp();

        // Form tambah mengecek DonaturPolicy::create (tombol Tambah Donatur cepat).
        Permission::findOrCreate('donatur.create', 'web');
        // Halaman detail mengecek DonaturPolicy::view (link ke Detail Donatur).
        Permission::findOrCreate('donatur.view', 'web');
    }

    public function test_create_pages_render_with_type_specific_labels(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($user)->get(route('penghimpunan.pundi.create'))
            ->assertOk()
            ->assertSee(__('penghimpunan.zisco.pundi.add_label'));

        $this->actingAs($user)->get(route('penghimpunan.kotak-amal.create'))
            ->assertOk()
            ->assertSee(__('penghimpunan.zisco.kotak_amal.add_label'))
            ->assertSee(__('penghimpunan.zisco.kotak_amal.donatur_label'));
    }

    public function test_edit_page_uses_encrypted_url_and_matches_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $pundi = ZiscoContainer::factory()->create();
        $kotak = ZiscoContainer::factory()->kotakAmal()->create();

        $this->actingAs($user)->get(route('penghimpunan.pundi.edit', ['ziscoContainer' => $pundi->encryptedRouteKey()]))
            ->assertOk()
            ->assertSee(__('penghimpunan.zisco.pundi.edit_label'));

        $this->actingAs($user)->get(route('penghimpunan.kotak-amal.edit', ['ziscoContainer' => $kotak->encryptedRouteKey()]))
            ->assertOk();

        // Kotak Amal tidak dibuka lewat URL Pundi; ID polos ditolak.
        $this->actingAs($user)->get(route('penghimpunan.pundi.edit', ['ziscoContainer' => $kotak->encryptedRouteKey()]))->assertNotFound();
        $this->actingAs($user)->get("/penghimpunan/pundi/{$pundi->id}/edit")->assertNotFound();
    }

    public function test_show_page_renders_history_sections_and_matches_type(): void
    {
        $user = $this->userWithPermissions([...self::PERMISSIONS, 'donation-transaction.view']);
        $pundi = ZiscoContainer::factory()->create();
        $kotak = ZiscoContainer::factory()->kotakAmal()->create();

        $this->actingAs($user)->get(route('penghimpunan.pundi.show', ['ziscoContainer' => $pundi->encryptedRouteKey()]))
            ->assertOk()
            ->assertSee($pundi->code)
            ->assertSee(__('penghimpunan.zisco_history.schedules_title'))
            ->assertSee(__('penghimpunan.zisco_history.transactions_title'))
            ->assertSee(__('penghimpunan.zisco_history.total_collected_label'))
            ->assertSee('hst-filters', false)
            ->assertSee('&quot;zisco_container_id&quot;:'.$pundi->id, false);

        // Kotak Amal menampilkan Donatur sebagai Lokasi (FR-PHM-04).
        $this->actingAs($user)->get(route('penghimpunan.kotak-amal.show', ['ziscoContainer' => $kotak->encryptedRouteKey()]))
            ->assertOk()
            ->assertSee(__('penghimpunan.zisco.kotak_amal.donatur_label'));

        $this->actingAs($user)->get(route('penghimpunan.pundi.show', ['ziscoContainer' => $kotak->encryptedRouteKey()]))->assertNotFound();
        $this->actingAs($user)->get("/penghimpunan/pundi/{$pundi->id}")->assertNotFound();
    }

    public function test_show_page_links_donatur_for_users_who_can_view_donatur(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['zisco-container.view', 'donatur.view']);
        $pundi = ZiscoContainer::factory()->create();
        // DonaturPolicy menilai scope lewat Organization Unit milik outlet Donatur.
        OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'outlet_id' => $pundi->donatur->outlet_id,
        ]);

        $this->actingAs($user)->get(route('penghimpunan.pundi.show', ['ziscoContainer' => $pundi->encryptedRouteKey()]))
            ->assertOk()
            // Token ID terenkripsi berbeda tiap render (msd-laravel-url), jadi cukup cek tautannya.
            ->assertSee('href="'.url('/donatur').'/', false)
            ->assertSee($pundi->donatur->name);
    }

    public function test_show_page_hides_transactions_without_transaction_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['zisco-container.view']);
        $pundi = ZiscoContainer::factory()->create();

        $this->actingAs($user)->get(route('penghimpunan.pundi.show', ['ziscoContainer' => $pundi->encryptedRouteKey()]))
            ->assertOk()
            ->assertSee(__('penghimpunan.zisco_history.schedules_title'))
            ->assertDontSee('hst-filters', false);
    }

    public function test_create_and_edit_pages_require_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $pundi = ZiscoContainer::factory()->create();

        $this->actingAs($user)->get(route('penghimpunan.pundi.create'))->assertForbidden();
        $this->actingAs($user)->get(route('penghimpunan.pundi.edit', ['ziscoContainer' => $pundi->encryptedRouteKey()]))->assertForbidden();
        $this->actingAs($user)->get(route('penghimpunan.pundi.show', ['ziscoContainer' => $pundi->encryptedRouteKey()]))->assertForbidden();
    }
}
