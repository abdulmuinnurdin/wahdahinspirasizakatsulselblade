<?php

namespace Tests\Feature\Penghimpunan;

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

    public function test_create_and_edit_pages_require_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $pundi = ZiscoContainer::factory()->create();

        $this->actingAs($user)->get(route('penghimpunan.pundi.create'))->assertForbidden();
        $this->actingAs($user)->get(route('penghimpunan.pundi.edit', ['ziscoContainer' => $pundi->encryptedRouteKey()]))->assertForbidden();
    }
}
