<?php

namespace App\Policies\Position;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class PositionPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('position.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('position.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('position.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('position.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('position.manage', self::GUARD);
    }
}
