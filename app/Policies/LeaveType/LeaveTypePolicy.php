<?php

namespace App\Policies\LeaveType;

use App\Models\User;

/** Master data global — cukup permission, tanpa scope. Guard dipaksa 'web'. */
class LeaveTypePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('leave-type.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('leave-type.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('leave-type.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('leave-type.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('leave-type.manage', self::GUARD);
    }
}
