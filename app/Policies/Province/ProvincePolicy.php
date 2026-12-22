<?php

namespace App\Policies\Province;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class ProvincePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('province.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('province.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('province.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('province.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('province.manage', self::GUARD);
    }
}
