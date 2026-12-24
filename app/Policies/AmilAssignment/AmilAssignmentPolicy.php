<?php

namespace App\Policies\AmilAssignment;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4, docs/prd/feature/19 BR-SCP-05): permission umum
 * DAN scoping Organization Unit lewat OrganizationUnitAccessService (closure table).
 * - view   : Amil pemilik assignment harus dalam scope viewer.
 * - create : Amil dalam scope DAN unit tujuan assignment baru dalam scope viewer
 *            (cegah viewer menempatkan Amil ke unit di luar wilayahnya).
 * - manage : unit assignment yang diubah (end/set-primary/change) dalam scope viewer.
 * - assignToUnit : unit tujuan aksi `change` (assignment pengganti) dalam scope viewer.
 * Guard dipaksa 'web' (msd-laravel-authorization §1).
 */
class AmilAssignmentPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function view(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('assignment.view', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil);
    }

    public function create(User $user, Amil $amil, int $organizationUnitId): bool
    {
        return $user->hasPermissionTo('assignment.create', self::GUARD)
            && $this->accessService->canAccessAmil($user, $amil)
            && $this->accessService->canAccessUnit($user, $organizationUnitId);
    }

    public function manage(User $user, AmilAssignment $assignment): bool
    {
        return $user->hasPermissionTo('assignment.manage', self::GUARD)
            && $this->accessService->canAccessUnit($user, $assignment->organization_unit_id);
    }

    public function assignToUnit(User $user, AmilAssignment $assignment, int $organizationUnitId): bool
    {
        return $this->manage($user, $assignment)
            && $this->accessService->canAccessUnit($user, $organizationUnitId);
    }
}
