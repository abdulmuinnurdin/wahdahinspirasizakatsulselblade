<?php

namespace App\Policies\UserAccess;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\User;
use App\Models\UserAccess\UserAccess;

/**
 * Access Scope management (PRD fitur 03 FR-ACC-01). Dua lapis (msd-laravel-authorization §4):
 * permission generik DAN target dalam scope Organization Unit viewer —
 * - target user: dalam scope viewer, atau belum punya scope sama sekali (akses pertama,
 *   OrganizationUnitAccessService::canManageAccessOf());
 * - baris UserAccess: level+unit baris itu harus bisa di-grant viewer sendiri
 *   (canGrantAccessLevel), supaya admin unit tidak mengubah/mencabut scope di unit lain.
 * Scope yang DIBERIKAN tetap divalidasi di UserAccessService. Guard dipaksa 'web'.
 */
class UserAccessPolicy
{
    private const GUARD = 'web';

    public function __construct(private readonly OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('user-access.view', self::GUARD);
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermissionTo('user-access.view', self::GUARD)
            && $this->accessService->canManageAccessOf($user, $target);
    }

    public function create(User $user, User $target): bool
    {
        return $user->hasPermissionTo('user-access.create', self::GUARD)
            && $this->accessService->canManageAccessOf($user, $target);
    }

    public function update(User $user, UserAccess $userAccess): bool
    {
        return $user->hasPermissionTo('user-access.update', self::GUARD)
            && $this->canTouchAccessRow($user, $userAccess);
    }

    /** Dipakai untuk delete/revoke scope (target UserAccess) dan assign/revoke role (target User). */
    public function manage(User $user, User|UserAccess $target): bool
    {
        if (! $user->hasPermissionTo('user-access.manage', self::GUARD)) {
            return false;
        }

        return $target instanceof UserAccess
            ? $this->canTouchAccessRow($user, $target)
            : $this->accessService->canManageAccessOf($user, $target);
    }

    private function canTouchAccessRow(User $user, UserAccess $userAccess): bool
    {
        return $this->accessService->canGrantAccessLevel(
            $user,
            (int) $userAccess->access_level_id,
            $userAccess->organization_unit_id !== null ? (int) $userAccess->organization_unit_id : null,
        );
    }
}
