<?php

namespace App\Policies\User;

use App\Models\User;

/**
 * Manajemen User (menu "Access -> User"). Guard dipaksa 'web' (msd-laravel-authorization §1).
 */
class UserPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('user.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('user.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('user.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('user.update', self::GUARD);
    }

    /** Dipakai untuk delete. */
    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('user.manage', self::GUARD);
    }
}
