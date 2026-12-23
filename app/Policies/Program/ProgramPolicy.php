<?php

namespace App\Policies\Program;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Program\Program;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping wilayah
 * (BR-PRG-13) — Program boleh dimiliki unit level manapun (dikonfirmasi §2.2b), scope
 * dihitung langsung dari `organization_unit_id` (tanpa indirection outlet seperti
 * MustahikPolicy, karena Program menyimpan `organization_unit_id` langsung).
 */
class ProgramPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('program.view', self::GUARD);
    }

    public function view(User $user, Program $program): bool
    {
        return $user->hasPermissionTo('program.view', self::GUARD)
            && $this->accessService->canAccessUnit($user, $program->organization_unit_id);
    }

    /**
     * Dashboard Monitoring (FR-PRG-10) menampilkan total nominal SPP, jadi butuh hak lihat
     * Program DAN hak lihat SPP.
     */
    public function monitorAny(User $user): bool
    {
        return $user->checkPermissionTo('program.view', self::GUARD)
            && $user->checkPermissionTo('program-disbursement.view', self::GUARD);
    }

    public function monitor(User $user, Program $program): bool
    {
        return $this->monitorAny($user)
            && $this->accessService->canAccessUnit($user, $program->organization_unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('program.create', self::GUARD);
    }

    /**
     * Dipanggil manual dari ProgramService::create() (bukan via $this->authorize(), karena
     * belum ada instance Program) — cegah user membuat Program di unit luar scope-nya
     * sendiri walau permission `program.create` umum sudah lolos (konsisten pola
     * MustahikPolicy::canCreateForOutlet()).
     */
    public function canCreateForUnit(User $user, int $organizationUnitId): bool
    {
        return $this->accessService->canAccessUnit($user, $organizationUnitId);
    }

    public function update(User $user, Program $program): bool
    {
        return $user->hasPermissionTo('program.update', self::GUARD)
            && $this->accessService->canAccessUnit($user, $program->organization_unit_id);
    }

    public function manage(User $user, Program $program): bool
    {
        return $user->hasPermissionTo('program.manage', self::GUARD)
            && $this->accessService->canAccessUnit($user, $program->organization_unit_id);
    }
}
