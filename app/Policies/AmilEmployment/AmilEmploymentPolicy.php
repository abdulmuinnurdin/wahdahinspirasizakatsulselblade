<?php

namespace App\Policies\AmilEmployment;

use App\Models\User;

/** NOTE: belum ada scoping Organization Unit (sama caveat dengan Policy Amil lainnya). */
class AmilEmploymentPolicy
{
    private const GUARD = 'web';

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('employment.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('employment.create', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('employment.manage', self::GUARD);
    }
}
