<?php

namespace App\Policies\User;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\User;

/**
 * Manajemen User (menu "Access -> User"). Dua lapis (msd-laravel-authorization §4):
 * permission umum DAN target user harus dalam scope Organization Unit viewer
 * (docs/prd/feature/19-scope-cascade-filtering-amil-user-backlog.md BR-SCP-02/05) — target
 * di luar scope (termasuk user tanpa UserAccess bagi viewer non-ALL) -> 403.
 * Guard dipaksa 'web' (msd-laravel-authorization §1).
 */
class UserPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('user.view', self::GUARD);
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermissionTo('user.view', self::GUARD)
            && $this->accessService->canAccessUser($user, $target);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('user.create', self::GUARD);
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermissionTo('user.update', self::GUARD)
            && $this->accessService->canAccessUser($user, $target);
    }

    /** Dipakai untuk delete. */
    public function manage(User $user, User $target): bool
    {
        return $user->hasPermissionTo('user.manage', self::GUARD)
            && $this->accessService->canAccessUser($user, $target);
    }
}
