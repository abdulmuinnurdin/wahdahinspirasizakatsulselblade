<?php

namespace App\Policies\Amil;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Amil\Amil;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping Organization Unit
 * (docs/prd/feature/19-scope-cascade-filtering-amil-user-backlog.md BR-SCP-01/05) — Amil
 * dalam scope kalau minimal satu assignment aktifnya (atau UserAccess valid User-nya)
 * berada di unit yang bisa diakses viewer, lewat OrganizationUnitAccessService (closure
 * table). Guard dipaksa 'web' (msd-laravel-authorization §1).
 *
 * viewAny/create tetap permission-only: listing di-scope di AmilService::list(), dan scope
 * unit saat create dijaga UserAccessService (privilege-escalation guard).
 */
class AmilPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('amil.view', self::GUARD);
    }

    public function view(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('amil.view', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('amil.create', self::GUARD);
    }

    public function update(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('amil.update', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil);
    }

    public function manage(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('amil.manage', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil);
    }
}
