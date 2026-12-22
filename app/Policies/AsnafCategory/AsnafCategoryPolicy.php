<?php

namespace App\Policies\AsnafCategory;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class AsnafCategoryPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('asnaf-category.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('asnaf-category.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('asnaf-category.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('asnaf-category.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('asnaf-category.manage', self::GUARD);
    }
}
