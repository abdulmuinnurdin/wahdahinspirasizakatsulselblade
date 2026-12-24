<?php

namespace Database\Seeders;

use App\Support\TransactionRetry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Permission Keuangan yang ditambahkan setelah role `keuangan` mungkin sudah ada di server.
     * Diberikan ke role yang sudah ada hanya pada run saat permission itu pertama kali dibuat.
     */
    private const KEUANGAN_LATER_PERMISSIONS = [
        // Export Excel Penghimpunan (PRD 22 §15 CR-E-02).
        'donation-transaction.export',
    ];

    /**
     * Catalog permission dibangun bertahap per modul (BR-RBAC-02, PRD fitur 03) —
     * daftar di bawah BUKAN final, baru modul Organization Unit. Role tetap GLOBAL,
     * tidak di-scope ke organization_unit (BR-RBAC-03) — scoping data sepenuhnya dari
     * `user_accesses` (fitur Access Scope), bukan dari role ini.
     *
     * firstOrCreate/syncPermissions wajib (bukan create polos) supaya idempotent,
     * sesuai skill msd-laravel-authorization.
     */
    public function run(): void
    {
        $permissions = [
            'organization.view',
            'organization.create',
            'organization.update',
            'organization.manage',
            'amil.view',
            'amil.create',
            'amil.update',
            'amil.manage',
            'membership.view',
            'membership.create',
            'membership.manage',
            'assignment.view',
            'assignment.create',
            'assignment.manage',
            'employment.view',
            'employment.create',
            'employment.manage',
            'employment-type.view',
            'employment-type.create',
            'employment-type.update',
            'employment-type.manage',
            'education-level.view',
            'education-level.create',
            'education-level.update',
            'education-level.manage',
            'document-type.view',
            'document-type.create',
            'document-type.update',
            'document-type.manage',
            'position.view',
            'position.create',
            'position.update',
            'position.manage',
            'country.view',
            'country.create',
            'country.update',
            'country.manage',
            'province.view',
            'province.create',
            'province.update',
            'province.manage',
            'city.view',
            'city.create',
            'city.update',
            'city.manage',
            'outlet.view',
            'outlet.create',
            'outlet.update',
            'outlet.manage',
            'leave-type.view',
            'leave-type.create',
            'leave-type.update',
            'leave-type.manage',
            'leave.view',
            'leave.create',
            'leave.manage',
            'attendance.view',
            'attendance.create',
            'attendance.manage',
            'audit-log.view',
            'audit-log.export',
            'role.view',
            'role.create',
            'role.update',
            'role.manage',
            'user.view',
            'user.create',
            'user.update',
            'user.manage',
            'user-access.view',
            'user-access.create',
            'user-access.update',
            'user-access.manage',
            'donatur-type.view',
            'donatur-type.create',
            'donatur-type.update',
            'donatur-type.manage',
            'donatur-category.view',
            'donatur-category.create',
            'donatur-category.update',
            'donatur-category.manage',
            'payment-method.view',
            'payment-method.create',
            'payment-method.update',
            'payment-method.manage',
            'receiving-account.view',
            'receiving-account.create',
            'receiving-account.update',
            'receiving-account.manage',
            'zisco-container.view',
            'zisco-container.create',
            'zisco-container.update',
            'zisco-container.manage',
            'pickup-schedule.view',
            'pickup-schedule.assign',
            'pickup-schedule.record',
            'pickup-schedule.record-on-behalf',
            'occupation.view',
            'occupation.create',
            'occupation.update',
            'occupation.manage',
            'business-field.view',
            'business-field.create',
            'business-field.update',
            'business-field.manage',
            'donatur.view',
            'donatur.create',
            'donatur.update',
            'donatur.manage',
            'mustahik.view',
            'mustahik.create',
            'mustahik.update',
            'mustahik.manage',
            'program-cluster.view',
            'program-cluster.create',
            'program-cluster.update',
            'program-cluster.manage',
            'program-field.view',
            'program-field.create',
            'program-field.update',
            'program-field.manage',
            'asnaf-category.view',
            'asnaf-category.create',
            'asnaf-category.update',
            'asnaf-category.manage',
            'fund-source.view',
            'fund-source.create',
            'fund-source.update',
            'fund-source.manage',
            'distribution-type.view',
            'distribution-type.create',
            'distribution-type.update',
            'distribution-type.manage',
            'program.view',
            'program.create',
            'program.update',
            'program.manage',
            'program-campaign.view',
            'program-campaign.create',
            'program-campaign.update',
            'program-disbursement.view',
            'program-disbursement.create',
            'program-disbursement.update',
            'program-disbursement.approve',
            'program-disbursement.disburse',
            'annual-goal.view',
            'annual-goal.create',
            'annual-goal.update',
            'annual-goal.manage',
            // Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-12).
            // Tanpa update/delete (ADR 0003).
            'donation-transaction.view',
            // Pengajuan Batal & keputusannya (BR-PHM-26/27).
            'donation-transaction.cancel-request',
            'donation-transaction.cancel-decide',
            'donation-transaction.create',
            // Verifikasi Keuangan (FR-PHM-09, BR-PHM-25).
            'donation-transaction.verify',
            // Export Excel semua List/History Penghimpunan (PRD 22 §15 CR-E-02).
            'donation-transaction.export',
        ];

        $created = [];

        foreach ($permissions as $permission) {
            if (Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web'])->wasRecentlyCreated) {
                $created[] = $permission;
            }
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);

        $this->seedKeuanganRole($created);
    }

    /**
     * Keuangan memverifikasi transaksi dan memutuskan Pengajuan Batal (PRD 22 BR-PHM-25/27),
     * serta mencairkan SPP yang sudah disetujui (PRD 16).
     * Permission hanya diisi saat role baru dibuat, supaya perubahan manual lewat halaman Role
     * tidak tertimpa saat seeder dijalankan ulang. Pengecualian: permission yang baru pertama kali
     * dibuat dan memang milik Keuangan (KEUANGAN_LATER_PERMISSIONS) ikut diberikan ke role yang
     * sudah ada, sekali saja, karena belum mungkin pernah dicabut manual.
     *
     * @param  array<int, string>  $createdPermissions  permission yang baru dibuat pada run ini
     */
    private function seedKeuanganRole(array $createdPermissions): void
    {
        TransactionRetry::run(function () use ($createdPermissions) {
            $keuangan = Role::firstOrCreate(['name' => 'keuangan', 'guard_name' => 'web']);

            if ($keuangan->wasRecentlyCreated) {
                $keuangan->syncPermissions([
                    'donation-transaction.view',
                    'donation-transaction.verify',
                    'donation-transaction.cancel-decide',
                    'program.view',
                    'program-campaign.view',
                    'program-disbursement.view',
                    'program-disbursement.disburse',
                    ...self::KEUANGAN_LATER_PERMISSIONS,
                ]);

                return;
            }

            $newForKeuangan = array_values(array_intersect(self::KEUANGAN_LATER_PERMISSIONS, $createdPermissions));

            if ($newForKeuangan !== []) {
                $keuangan->givePermissionTo($newForKeuangan);
            }
        });
    }
}
