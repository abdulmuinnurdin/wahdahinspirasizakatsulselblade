<?php

namespace App\Policies\EducationLevel;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class EducationLevelPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('education-level.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('education-level.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('education-level.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('education-level.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('education-level.manage', self::GUARD);
    }
}
