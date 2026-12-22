<?php

namespace Tests\Feature\Penghimpunan;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Role `keuangan` bawaan seeder dipakai di halaman sungguhan (FR-PHM-09, BR-PHM-25/27, pencairan SPP PRD 16). */
class KeuanganRoleAccessTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    public function test_keuangan_role_opens_finance_pages_but_cannot_record_transactions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->buildPenghimpunanUnits();
        $user = $this->unitUser($this->units['outletA'], []);
        $user->assignRole('keuangan');

        $this->actingAs($user);

        $this->get(route('penghimpunan.program-transactions.index'))->assertOk();
        $this->get(route('penghimpunan.verifications.index'))->assertOk();
        $this->get(route('penghimpunan.cancellation-requests.index'))->assertOk();
        $this->get(route('program.disbursements'))->assertOk();
        $this->get(route('penghimpunan.program-transactions.create'))->assertForbidden();
    }
}
