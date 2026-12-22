<?php

namespace Tests\Unit\Seeders;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_keuangan_role_can_only_view_verify_and_decide_cancellations(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['donation-transaction.view', 'donation-transaction.verify', 'donation-transaction.cancel-decide'],
            Role::findByName('keuangan', 'web')->permissions->pluck('name')->all(),
        );
    }

    public function test_reseeding_keeps_manual_changes_to_keuangan_role(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Role::findByName('keuangan', 'web')->syncPermissions(['donation-transaction.view', 'program-disbursement.disburse']);

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(1, Role::query()->where('name', 'keuangan')->count());
        $this->assertEqualsCanonicalizing(
            ['donation-transaction.view', 'program-disbursement.disburse'],
            Role::findByName('keuangan', 'web')->permissions->pluck('name')->all(),
        );
    }
}
