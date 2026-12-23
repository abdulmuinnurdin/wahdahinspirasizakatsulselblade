<?php

namespace App\Policies\ProgramCampaign;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission `program-campaign.*` DAN scoping
 * wilayah (BR-PRG-13). Campaign tidak menyimpan unit sendiri — scope diwarisi dari
 * `programs.organization_unit_id` milik Program induknya.
 */
class ProgramCampaignPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('program-campaign.view', self::GUARD);
    }

    public function view(User $user, ProgramCampaign $campaign): bool
    {
        return $user->hasPermissionTo('program-campaign.view', self::GUARD)
            && $this->canAccessCampaign($user, $campaign);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('program-campaign.create', self::GUARD);
    }

    /** Dipanggil manual dari controller store() — Program induk wajib dalam scope user. */
    public function canCreateForProgram(User $user, Program $program): bool
    {
        return $this->accessService->canAccessUnit($user, $program->organization_unit_id);
    }

    public function update(User $user, ProgramCampaign $campaign): bool
    {
        return $user->hasPermissionTo('program-campaign.update', self::GUARD)
            && $this->canAccessCampaign($user, $campaign);
    }

    private function canAccessCampaign(User $user, ProgramCampaign $campaign): bool
    {
        return $this->accessService->canAccessUnit($user, $campaign->program->organization_unit_id);
    }
}
