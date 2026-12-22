<?php

namespace App\Policies\DonaturCategory;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class DonaturCategoryPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('donatur-category.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('donatur-category.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('donatur-category.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('donatur-category.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('donatur-category.manage', self::GUARD);
    }
}
