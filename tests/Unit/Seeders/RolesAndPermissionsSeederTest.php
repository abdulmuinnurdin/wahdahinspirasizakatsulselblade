<?php

namespace Tests\Unit\Seeders;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolesAndPermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_keuangan_role_gets_only_finance_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertEqualsCanonicalizing(
            [
                'donation-transaction.view', 'donation-transaction.verify', 'donation-transaction.cancel-decide',
                'program.view', 'program-campaign.view', 'program-disbursement.view', 'program-disbursement.disburse',
                'donation-transaction.export',
            ],
            Role::findByName('keuangan', 'web')->permissions->pluck('name')->all(),
        );
    }

    public function test_reseeding_keeps_manual_changes_to_keuangan_role(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Role::findByName('keuangan', 'web')->syncPermissions(['donation-transaction.view', 'donatur.view']);

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(1, Role::query()->where('name', 'keuangan')->count());
        $this->assertEqualsCanonicalizing(
            ['donation-transaction.view', 'donatur.view'],
            Role::findByName('keuangan', 'web')->permissions->pluck('name')->all(),
        );
    }

    public function test_existing_keuangan_role_receives_export_permission_once(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        // Server lama: permission export belum ada saat role keuangan dibuat.
        Permission::findByName('donation-transaction.export', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertTrue(Role::findByName('keuangan', 'web')->hasPermissionTo('donation-transaction.export', 'web'));

        // Setelah dicabut manual, seeder berikutnya tidak memberikannya lagi.
        Role::findByName('keuangan', 'web')->revokePermissionTo('donation-transaction.export');
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertFalse(Role::findByName('keuangan', 'web')->fresh()->hasPermissionTo('donation-transaction.export', 'web'));
    }
}
