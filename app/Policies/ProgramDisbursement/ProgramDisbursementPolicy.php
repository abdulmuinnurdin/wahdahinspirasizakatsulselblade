<?php

namespace App\Policies\ProgramDisbursement;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission `program-disbursement.*` DAN scoping
 * wilayah unit pengaju (BR-PRG-13). Hak approve per tahap (BR-PRG-12) dicek di
 * ProgramDisbursementApprovalService (harus punya baris `pending` di tier berjalan).
 *
 * checkPermissionTo (bukan hasPermissionTo): policy ini juga dipakai serializer untuk flag
 * `can_update`/`can_disburse`, jadi permission yang belum di-seed harus berarti "tidak
 * boleh", bukan exception 500.
 */
class ProgramDisbursementPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('program-disbursement.view', self::GUARD);
    }

    public function view(User $user, ProgramDisbursement $disbursement): bool
    {
        return $user->checkPermissionTo('program-disbursement.view', self::GUARD)
            && $this->accessService->canAccessUnit($user, $disbursement->organization_unit_id);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('program-disbursement.create', self::GUARD);
    }

    /** Kegiatan yang diajukan SPP-nya wajib berada di Program dalam scope user. */
    public function canSubmitForCampaign(User $user, ProgramCampaign $campaign): bool
    {
        return $this->accessService->canAccessUnit($user, $campaign->program->organization_unit_id);
    }

    public function update(User $user, ProgramDisbursement $disbursement): bool
    {
        return $user->checkPermissionTo('program-disbursement.update', self::GUARD)
            && $this->accessService->canAccessUnit($user, $disbursement->organization_unit_id);
    }

    public function approve(User $user, ProgramDisbursement $disbursement): bool
    {
        return $user->checkPermissionTo('program-disbursement.approve', self::GUARD);
    }

    public function disburse(User $user, ProgramDisbursement $disbursement): bool
    {
        return $user->checkPermissionTo('program-disbursement.disburse', self::GUARD)
            && $this->accessService->canAccessUnit($user, $disbursement->organization_unit_id);
    }
}
