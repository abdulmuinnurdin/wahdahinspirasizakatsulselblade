<?php

namespace App\Policies\AmilAssignment;

use App\Models\User;

/**
 * NOTE: belum ada scoping Organization Unit (akan jadi PENTING begitu fitur ini dipakai
 * modul transaksi lain — ARC-14). Untuk sekarang permission-only, sama caveat dengan
 * AmilPolicy/OrganizationMemberPolicy. Guard dipaksa 'web' (skill msd-laravel-authorization §1).
 */
class AmilAssignmentPolicy
{
    private const GUARD = 'web';

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('assignment.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('assignment.create', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('assignment.manage', self::GUARD);
    }
}
