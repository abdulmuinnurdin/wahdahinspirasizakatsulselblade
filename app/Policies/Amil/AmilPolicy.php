<?php

namespace App\Policies\Amil;

use App\Models\User;

/**
 * NOTE: belum ada scoping Organization Unit di sini — Amil belum terhubung ke organization
 * unit langsung (itu lewat Assignment, fitur 07, belum dibangun). Begitu fitur 07 ada,
 * Policy ini WAJIB direvisi untuk tambah lapis scope (konsisten OrganizationUnitPolicy),
 * supaya tidak jadi IDOR permanen. Guard dipaksa 'web' (skill msd-laravel-authorization §1).
 */
class AmilPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('amil.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('amil.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('amil.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('amil.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('amil.manage', self::GUARD);
    }
}
