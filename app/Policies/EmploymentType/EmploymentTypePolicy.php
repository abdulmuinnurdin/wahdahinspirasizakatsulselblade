<?php

namespace App\Policies\EmploymentType;

use App\Models\User;

/** Master data global — cukup permission, tanpa scope. Guard dipaksa 'web'. */
class EmploymentTypePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('employment-type.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('employment-type.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('employment-type.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('employment-type.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('employment-type.manage', self::GUARD);
    }
}
