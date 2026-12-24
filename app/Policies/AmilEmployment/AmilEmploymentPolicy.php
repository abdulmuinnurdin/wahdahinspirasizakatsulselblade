<?php

namespace App\Policies\AmilEmployment;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Amil\Amil;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4, docs/prd/feature/19 BR-SCP-05): permission umum
 * DAN Amil pemilik employment harus dalam scope Organization Unit viewer (employment
 * sendiri tidak punya organization_unit_id). Guard dipaksa 'web'.
 */
class AmilEmploymentPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function view(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('employment.view', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil);
    }

    public function create(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('employment.create', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil);
    }

    public function manage(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('employment.manage', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil);
    }
}
