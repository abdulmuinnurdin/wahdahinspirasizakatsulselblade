<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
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
            'annual-goal.view',
            'annual-goal.create',
            'annual-goal.update',
            'annual-goal.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);
    }
}
