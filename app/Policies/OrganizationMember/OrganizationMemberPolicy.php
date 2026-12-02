<?php

namespace App\Policies\OrganizationMember;

use App\Models\User;

/**
 * NOTE: belum ada scoping Organization Unit (sama caveat dengan AmilPolicy — menyusul
 * fitur 07). Guard dipaksa 'web' (skill msd-laravel-authorization §1).
 */
class OrganizationMemberPolicy
{
    private const GUARD = 'web';

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('membership.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('membership.create', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('membership.manage', self::GUARD);
    }
}
