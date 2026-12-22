<?php

namespace App\Policies\BusinessField;

use App\Models\User;

/** Master data global (bukan per Organization Unit) — cukup permission, tanpa scope. */
class BusinessFieldPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('business-field.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('business-field.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('business-field.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('business-field.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('business-field.manage', self::GUARD);
    }
}
