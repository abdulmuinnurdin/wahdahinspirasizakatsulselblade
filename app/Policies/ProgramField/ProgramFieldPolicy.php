<?php

namespace App\Policies\ProgramField;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class ProgramFieldPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('program-field.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('program-field.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('program-field.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('program-field.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('program-field.manage', self::GUARD);
    }
}
