<?php

namespace App\Policies\Country;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class CountryPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('country.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('country.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('country.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('country.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('country.manage', self::GUARD);
    }
}
