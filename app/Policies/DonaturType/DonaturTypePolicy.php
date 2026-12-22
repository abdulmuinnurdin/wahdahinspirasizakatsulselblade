<?php

namespace App\Policies\DonaturType;

use App\Models\User;

/** Master data global (bukan per Organization Unit) — cukup permission, tanpa scope. */
class DonaturTypePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('donatur-type.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('donatur-type.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('donatur-type.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('donatur-type.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('donatur-type.manage', self::GUARD);
    }
}
