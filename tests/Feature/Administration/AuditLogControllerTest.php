<?php

namespace Tests\Feature\Administration;

use App\Http\Services\OrganizationUnitService;
use App\Models\AuditLog\AuditLog;
use App\Models\Country\Country;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Province\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Halaman Administration -> Audit Trail (docs/prd/issues/09-audit-trail/01-scope-unit-audit.md,
 * 13-halaman-audit-dua-tab-dan-api.md).
 */
class AuditLogControllerTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    public function test_user_without_permission_gets_forbidden_on_audit_page(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('administration.audit-logs'))
            ->assertForbidden();
    }

    public function test_user_with_permission_can_open_audit_page_and_sees_the_menu(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSee(route('administration.audit-logs'), false);
    }

    public function test_sidebar_hides_audit_menu_for_user_without_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('administration.audit-logs'), false);
    }

    /** Permission belum di-seed sama sekali tidak boleh membuat halaman lain gagal render. */
    public function test_sidebar_renders_when_audit_permission_is_not_seeded(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('administration.audit-logs'), false);
    }

    public function test_page_renders_activity_and_data_change_tabs_in_indonesian(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['language' => 'id']);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSeeInOrder(['Aktivitas User', 'Perubahan Data'])
            ->assertSee('/user-activity-logs', false)
            ->assertSee('/audit-logs?page', false)
            ->assertSee('Semua kategori')
            ->assertSee('Akses Menu')
            ->assertSee('Lihat Detail Data')
            ->assertSee('Ditolak')
            ->assertSee('Semua pelaku')
            ->assertSee('Semua subjek')
            ->assertSee('Semua modul')
            ->assertSee('Perangkat')
            ->assertSee('Data Terkait')
            // Default 7 hari terakhir dalam tanggal lokal (WITA).
            ->assertSee('value="2026-12-16"', false)
            ->assertSee('value="2026-12-22"', false);
    }

    public function test_page_renders_tabs_and_labels_in_english(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['language' => 'en']);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSeeInOrder(['User Activity', 'Data Changes'])
            ->assertSee('All categories')
            ->assertSee('Menu Access')
            ->assertSee('Denied')
            ->assertSee('Device')
            ->assertSee('Related Data')
            ->assertDontSee('Semua kategori');
    }

    /** FR-ACT-08: pilihan sumber Data aktif / Arsip di kedua tab, ikut dikirim sebagai filter[source]. */
    public function test_page_renders_source_selector_on_both_tabs_in_indonesian(): void
    {
        config(['audit.retention_days' => 400]);
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['language' => 'id']);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSeeInOrder(['id="act-filter-source"', 'value="live"', 'Data aktif', 'value="archive"', 'Arsip'], false)
            ->assertSeeInOrder(['id="md-filter-source"', 'value="live"', 'Data aktif', 'value="archive"', 'Arsip'], false)
            ->assertSee('id="act-archive-note"', false)
            ->assertSee('id="md-archive-note"', false)
            ->assertSee('Arsip berisi log yang lebih tua dari 400 hari.')
            ->assertSee("addFilter(query, 'source', sourceFilter('act'))", false)
            ->assertSee("addFilter(query, 'source', sourceFilter('md'))", false);
    }

    public function test_page_renders_source_selector_in_english(): void
    {
        config(['audit.retention_days' => 365]);
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['language' => 'en']);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSeeInOrder(['id="act-filter-source"', 'Active data', 'Archive'], false)
            ->assertSeeInOrder(['id="md-filter-source"', 'Active data', 'Archive'], false)
            ->assertSee('The archive holds logs older than 365 days.')
            ->assertDontSee('Data aktif');
    }

    /** §25 D-03: Akun Terhapus tetap bisa dipilih sebagai filter, dengan penanda "(dihapus)". */
    public function test_user_filter_lists_deleted_accounts_with_marker(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['language' => 'id']);
        User::factory()->create(['name' => 'Admin Lama'])->delete();

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSee('Admin Lama (dihapus)');
    }

    public function test_module_filter_lists_readable_module_names(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['language' => 'id']);
        AuditLog::factory()->create(['auditable_type' => Mustahik::class]);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSee('value="'.e(Mustahik::class).'"', false)
            ->assertSee('>Mustahik</option>', false);
    }

    /** BR-ACT-15: pilihan organisasi hanya unit dalam scope viewer, bukan unit induk/sejajar. */
    public function test_unit_filter_only_lists_units_in_viewer_scope(): void
    {
        $service = app(OrganizationUnitService::class);
        $country = Country::factory()->create();
        $countryUnit = $service->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'name' => 'Unit Negara Induk', 'country_id' => $country->id]);
        $own = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE, 'name' => 'Unit Provinsi Sendiri', 'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create(['country_id' => $country->id])->id,
        ]);
        $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE, 'name' => 'Unit Provinsi Sejajar', 'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create(['country_id' => $country->id])->id,
        ]);

        $this->actingAs($this->userWithProvinceScope($own, ['audit-log.view']))
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSee('Unit Provinsi Sendiri')
            ->assertDontSee('Unit Provinsi Sejajar')
            ->assertDontSee('Unit Negara Induk');
    }

    /** FR-ACT-06: Aktivitas dan Perubahan Data saling bertautan lewat trace_id. */
    public function test_page_links_activities_and_data_changes_by_trace_id(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['language' => 'id']);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSee("addFilter(query, 'trace_id', activities.traceId)", false)
            ->assertSee("addFilter(query, 'trace_id', changes.traceId)", false)
            ->assertSee('Menampilkan baris dari request yang sama')
            ->assertSee('Hapus tautan');
    }
}
