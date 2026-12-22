<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MasterDataPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public static function pageRoutes(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'master-data.countries' => ['master-data.countries'],
            'master-data.provinces' => ['master-data.provinces'],
            'master-data.cities' => ['master-data.cities'],
            'master-data.outlets' => ['master-data.outlets'],
            'master-data.organization-units' => ['master-data.organization-units'],
            'master-data.positions' => ['master-data.positions'],
            'master-data.employment-types' => ['master-data.employment-types'],
            'master-data.education-levels' => ['master-data.education-levels'],
            'master-data.document-types' => ['master-data.document-types'],
            'master-data.program-clusters' => ['master-data.program-clusters'],
            'master-data.program-fields' => ['master-data.program-fields'],
            'master-data.asnaf-categories' => ['master-data.asnaf-categories'],
            'master-data.donatur-categories' => ['master-data.donatur-categories'],
            'master-data.payment-methods' => ['master-data.payment-methods'],
            'master-data.receiving-accounts' => ['master-data.receiving-accounts'],
            'master-data.fund-sources' => ['master-data.fund-sources'],
            'master-data.distribution-types' => ['master-data.distribution-types'],
            'program.annual-goals' => ['program.annual-goals'],
            'program.programs' => ['program.programs'],
            'program.campaigns' => ['program.campaigns'],
            'program.disbursements' => ['program.disbursements'],
            'program.monitoring' => ['program.monitoring'],
            'penghimpunan.program-transactions.index' => ['penghimpunan.program-transactions.index'],
            'penghimpunan.program-transactions.create' => ['penghimpunan.program-transactions.create'],
            'penghimpunan.pundi.index' => ['penghimpunan.pundi.index'],
            'penghimpunan.kotak-amal.index' => ['penghimpunan.kotak-amal.index'],
        ];
    }

    /**
     * Pastikan halaman admin (layout + sidebar + navbar yang baru disentuh untuk
     * language switcher) tetap render tanpa error di kedua locale, sesuai
     * ./.claude/skills/msd-laravel-i18n/SKILL.md.
     */
    public function test_admin_pages_render_successfully_in_both_locales(): void
    {
        $user = User::factory()->create(['language' => 'id']);
        // Halaman catat Transaksi Program dicek Policy create (PRD 22 FR-PHM-12).
        Permission::firstOrCreate(['name' => 'donation-transaction.create', 'guard_name' => 'web']);
        $user->givePermissionTo('donation-transaction.create');
        // Tombol Tambah Donatur cepat dicek DonaturPolicy::create (PRD 22 FR-PHM-06).
        Permission::firstOrCreate(['name' => 'donatur.create', 'guard_name' => 'web']);

        foreach (self::pageRoutes() as [$routeName]) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }

        $user->update(['language' => 'en']);

        foreach (self::pageRoutes() as [$routeName]) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }
    }
}
