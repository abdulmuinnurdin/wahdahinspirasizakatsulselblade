<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Orkestrasi Membership (docs/prd/feature/06-membership.md). FR-MEM-02 SEKARANG LENGKAP
 * (2026-12-01): langkah 1 (auto-end assignment), 2 (auto-end employment), dan 3 (cabut
 * RBAC) semua jalan dalam satu transaction.
 */
class MembershipService
{
    /**
     * @var string
     */
    protected $headerLog = '[MembershipService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly AssignmentService $assignmentService,
        private readonly EmploymentService $employmentService,
        private readonly AuditService $auditService,
    ) {}

    /** Mendaftarkan keanggotaan aktif untuk Amil. Satu Amil hanya boleh punya satu keanggotaan. */
    public function create(Amil $amil, array $attributes): OrganizationMember
    {
        $traceId = TraceId::current();

        if ($amil->membership()->exists()) {
            throw ValidationException::withMessages(['amil_id' => __('errors.membership.already_exists')]);
        }

        // Status default DB TIDAK ikut ter-refresh otomatis ke model in-memory setelah
        // INSERT (MySQL tidak mengembalikan default value) — set eksplisit.
        $membership = TransactionRetry::run(function () use ($amil, $attributes) {
            $membership = $amil->membership()->create([
                ...$attributes,
                'status' => OrganizationMember::STATUS_ACTIVE,
            ]);

            $this->auditService->log('amil.membership.created', $membership, null, $membership->getAttributes());

            return $membership;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'organization_member_id' => $membership->id]
        );

        return $membership;
    }

    /** FR-MEM-02 (lengkap — lihat NOTE class ini). */
    public function end(OrganizationMember $membership, ?string $endsAt = null): OrganizationMember
    {
        $traceId = TraceId::current();
        $amil = $membership->amil;

        $membership = TransactionRetry::run(function () use ($membership, $endsAt) {
            $old = ['status' => $membership->status, 'ends_at' => $membership->ends_at];

            $membership->update([
                'status' => OrganizationMember::STATUS_ENDED,
                'ends_at' => $endsAt ?? now()->toDateString(),
            ]);

            $this->auditService->log('amil.membership.updated', $membership, $old, [
                'status' => $membership->status, 'ends_at' => $membership->ends_at,
            ]);

            $this->endActiveAssignments($membership);
            $this->endActiveEmployment($membership->amil);
            $this->revokeAccess($membership->amil);

            return $membership;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'END => '.$traceId.' => end : SUCCESS',
            ['trace_id' => $traceId, 'organization_member_id' => $membership->id, 'amil_id' => $amil->id]
        );

        return $membership->fresh();
    }

    /** FR-MEM-02 langkah 1 (fitur 07): auto-end seluruh assignment aktif Amil ini. */
    private function endActiveAssignments(OrganizationMember $membership): void
    {
        $activeAssignments = AmilAssignment::query()
            ->where('organization_member_id', $membership->id)
            ->where('status', AmilAssignment::STATUS_ACTIVE)
            ->get();

        foreach ($activeAssignments as $assignment) {
            $this->assignmentService->end($assignment, 'Membership diakhiri');
        }
    }

    /** FR-MEM-02 langkah 2 (fitur 08): auto-end employment aktif Amil ini (BR-EMP-06: maks 1 aktif). */
    private function endActiveEmployment(Amil $amil): void
    {
        $activeEmployment = AmilEmployment::query()
            ->where('amil_id', $amil->id)
            ->where('status', AmilEmployment::STATUS_ACTIVE)
            ->first();

        if ($activeEmployment) {
            $this->employmentService->end($activeEmployment);
        }
    }

    /** BR-MEM-02 langkah 3 (fitur 03 RBAC): cabut seluruh role + access scope user terhubung. */
    private function revokeAccess(Amil $amil): void
    {
        $user = $amil->user;

        if (! $user) {
            return;
        }

        $oldRoleNames = $user->getRoleNames()->values()->all();
        $user->syncRoles([]);

        $this->auditService->log(
            'user.role.updated', $user, ['roles' => $oldRoleNames], ['roles' => []],
            'Membership diakhiri', $user->id,
        );

        $activeAccessCount = $user->userAccesses()->where('is_active', true)->count();
        $user->userAccesses()->update(['is_active' => false]);
        // Update massal tidak memicu event UserAccess -> forget cache scope manual (BR-SCP-06).
        OrganizationUnitAccessService::forgetScopeCache($user->id);

        $this->auditService->log(
            'user.access.revoked', $user, ['active_count' => $activeAccessCount], ['active_count' => 0],
            'Membership diakhiri', $user->id,
        );
    }
}
