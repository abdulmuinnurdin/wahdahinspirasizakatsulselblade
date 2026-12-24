<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Position\Position;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Orkestrasi Assignment (docs/prd/feature/07-assignment-context-switching.md). */
class AssignmentService
{
    /**
     * @var string
     */
    protected $headerLog = '[AssignmentService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /** FR-ASG-05: seluruh assignment (aktif + histori) milik satu Amil, dengan filter status opsional. */
    public function listForAmil(Amil $amil, ?string $status = null): Collection
    {
        $membership = $amil->membership;

        if (! $membership) {
            return collect();
        }

        $query = AmilAssignment::query()
            ->where('organization_member_id', $membership->id)
            ->with('organizationUnit', 'position');

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('starts_at')->get();
    }

    /**
     * Menempatkan Amil di sebuah unit. Ditolak kalau keanggotaannya tidak aktif, jabatannya tidak
     * berlaku untuk jenis unit itu, atau sudah ada assignment aktif di unit yang sama.
     */
    public function create(Amil $amil, array $attributes): AmilAssignment
    {
        $traceId = TraceId::current();

        $membership = $amil->membership;

        if (! $membership || $membership->status !== 'active') {
            throw ValidationException::withMessages(['membership' => __('errors.assignment.no_membership')]);
        }

        $organizationUnit = OrganizationUnit::query()->findOrFail($attributes['organization_unit_id']);
        $position = Position::query()->with('eligibleUnitTypes')->findOrFail($attributes['position_id']);

        if (! $position->isEligibleForUnitType($organizationUnit->unit_type)) {
            throw ValidationException::withMessages(['position_id' => __('errors.assignment.position_not_eligible')]);
        }

        $this->assertNoActiveAssignmentOnSameUnit($membership->id, $organizationUnit->id);

        $assignment = TransactionRetry::run(function () use ($membership, $organizationUnit, $position, $attributes) {
            $assignment = AmilAssignment::query()->create([
                'organization_member_id' => $membership->id,
                'organization_unit_id' => $organizationUnit->id,
                'position_id' => $position->id,
                'status' => AmilAssignment::STATUS_ACTIVE,
                'is_primary' => false,
                'starts_at' => $attributes['starts_at'] ?? now()->toDateString(),
                'notes' => $attributes['notes'] ?? null,
            ]);

            $this->auditService->log('amil.assignment.created', $assignment, null, $assignment->getAttributes());

            return $assignment;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_assignment_id' => $assignment->id]
        );

        return $assignment->loadMissing('organizationUnit', 'position');
    }

    /**
     * Mengakhiri assignment dengan alasan. Tanggal berakhir default hari ini dan tidak boleh
     * sebelum tanggal mulai.
     */
    public function end(AmilAssignment $assignment, string $reason, ?string $endsAt = null): AmilAssignment
    {
        $traceId = TraceId::current();
        $resolvedEndsAt = $endsAt ?? now()->toDateString();

        // BR-ASG-09: ends_at tidak boleh lebih awal daripada starts_at.
        if ($assignment->starts_at && $resolvedEndsAt < $assignment->starts_at->toDateString()) {
            throw ValidationException::withMessages(['ends_at' => __('errors.assignment.ends_before_starts')]);
        }

        TransactionRetry::run(function () use ($assignment, $reason, $resolvedEndsAt) {
            $old = ['status' => $assignment->status, 'ends_at' => $assignment->ends_at];

            $assignment->update([
                'status' => AmilAssignment::STATUS_ENDED,
                'ends_at' => $resolvedEndsAt,
                'reason' => $reason,
            ]);

            $this->auditService->log('amil.assignment.ended', $assignment, $old, [
                'status' => $assignment->status, 'ends_at' => $assignment->ends_at,
            ], $reason);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'END => '.$traceId.' => end : SUCCESS',
            ['trace_id' => $traceId, 'amil_assignment_id' => $assignment->id]
        );

        return $assignment->fresh()->loadMissing('organizationUnit', 'position');
    }

    /** BR-ASG-04: unset primary lama (kalau ada) + set baru, atomik. */
    public function setPrimary(AmilAssignment $assignment, string $reason): AmilAssignment
    {
        $traceId = TraceId::current();

        if ($assignment->status !== AmilAssignment::STATUS_ACTIVE) {
            throw ValidationException::withMessages(['status' => __('errors.assignment.ended_cannot_be_primary')]);
        }

        $assignment = TransactionRetry::run(function () use ($assignment, $reason) {
            AmilAssignment::query()
                ->where('organization_member_id', $assignment->organization_member_id)
                ->where('is_primary', true)
                ->update(['is_primary' => false]);

            $assignment->update(['is_primary' => true, 'reason' => $reason]);

            $this->auditService->log('amil.assignment.primary_changed', $assignment, ['is_primary' => false], ['is_primary' => true], $reason);

            return $assignment;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SET_PRIMARY => '.$traceId.' => setPrimary : SUCCESS',
            ['trace_id' => $traceId, 'amil_assignment_id' => $assignment->id]
        );

        return $assignment->fresh()->loadMissing('organizationUnit', 'position');
    }

    /** BR-ASG-06/07: perpindahan unit/posisi = end lama + create baru, SATU transaction. */
    public function change(Amil $amil, AmilAssignment $oldAssignment, array $newAttributes, string $reason): AmilAssignment
    {
        $traceId = TraceId::current();

        $newAssignment = TransactionRetry::run(function () use ($amil, $oldAssignment, $newAttributes, $reason) {
            $this->end($oldAssignment, $reason);

            return $this->create($amil, $newAttributes);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CHANGE => '.$traceId.' => change : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'old_assignment_id' => $oldAssignment->id, 'new_assignment_id' => $newAssignment->id]
        );

        return $newAssignment;
    }

    /** Satu Amil hanya boleh punya satu assignment aktif di unit yang sama. */
    private function assertNoActiveAssignmentOnSameUnit(int $organizationMemberId, int $organizationUnitId): void
    {
        $exists = AmilAssignment::query()
            ->where('organization_member_id', $organizationMemberId)
            ->where('organization_unit_id', $organizationUnitId)
            ->where('status', AmilAssignment::STATUS_ACTIVE)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['organization_unit_id' => __('errors.assignment.duplicate_active_in_unit')]);
        }
    }
}
