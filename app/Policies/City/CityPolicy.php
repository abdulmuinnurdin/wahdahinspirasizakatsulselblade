<?php

namespace App\Policies\City;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class CityPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('city.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('city.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('city.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('city.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('city.manage', self::GUARD);
    }
}
