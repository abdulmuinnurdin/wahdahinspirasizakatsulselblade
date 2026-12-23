<?php

namespace App\Policies\Outlet;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class OutletPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('outlet.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('outlet.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('outlet.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('outlet.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('outlet.manage', self::GUARD);
    }
}
