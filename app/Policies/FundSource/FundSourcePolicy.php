<?php

namespace App\Policies\FundSource;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class FundSourcePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('fund-source.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('fund-source.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('fund-source.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('fund-source.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('fund-source.manage', self::GUARD);
    }
}
