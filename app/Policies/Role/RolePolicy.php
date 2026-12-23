<?php

namespace App\Policies\Role;

use App\Models\User;

/**
 * Role (RBAC, PRD fitur 03 FR-RBAC-01) — master data global, tanpa scope
 * Organization Unit (BR-RBAC-03). Guard dipaksa 'web' (msd-laravel-authorization §1).
 */
class RolePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('role.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('role.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('role.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('role.update', self::GUARD);
    }

    /** Dipakai untuk delete, syncPermissions, dan assign/revoke role ke user. */
    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('role.manage', self::GUARD);
    }
}
