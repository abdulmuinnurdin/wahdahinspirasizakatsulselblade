<?php

namespace App\Policies\DistributionType;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class DistributionTypePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('distribution-type.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('distribution-type.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('distribution-type.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('distribution-type.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('distribution-type.manage', self::GUARD);
    }
}
