<?php

namespace App\Policies\UserAccess;

use App\Models\User;

/**
 * Access Scope management (PRD fitur 03 FR-ACC-01) — menyentuh user lain, bukan
 * data milik user sendiri, jadi cukup permission generik tanpa scope Organization
 * Unit di Policy ini sendiri (scope yang DIBERIKAN divalidasi di UserAccessService,
 * bukan "siapa boleh mengelola siapa"). Guard dipaksa 'web' (msd-laravel-authorization §1).
 *
 * Tidak ada privilege-escalation guard di sini (keputusan user) — dicatat sebagai
 * item tertunda di .prd/feature/03-master-access-rbac.md.
 */
class UserAccessPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('user-access.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('user-access.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('user-access.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('user-access.update', self::GUARD);
    }

    /** Dipakai untuk delete/revoke scope dan assign/revoke role ke user. */
    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('user-access.manage', self::GUARD);
    }
}
