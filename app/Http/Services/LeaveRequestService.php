<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\User;
use App\Notifications\LeaveRequestDecidedNotification;
use App\Notifications\LeaveRequestSubmittedNotification;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

/**
 * Orkestrasi Leave Request (docs/prd/feature/10-leave-management.md). BR-LEAVE-02: approver
 * adalah pemegang Assignment primary aktif di organization_unit yang sama dengan pemohon.
 *
 * ASUMSI (belum dikonfirmasi user, lihat section "Catatan Implementasi" PRD 10 — OQ-LEAVE-01):
 * kalau pemohon sendiri satu-satunya pemegang primary assignment di unit itu (tidak ada
 * atasan di unit yang sama), fallback naik ke ancestor organization_unit terdekat yang
 * punya pemegang primary assignment aktif lain; kalau sampai root tidak ketemu, fallback
 * terakhir adalah siapapun yang punya permission `leave.manage` (admin HR) DAN Amil pemohon
 * berada dalam scope Organization Unit-nya.
 */
class LeaveRequestService
{
    protected $headerLog = '[LeaveRequestService] => ';

    protected $channelLog = 'frontend';

    public function __construct(
        private readonly OrganizationUnitAccessService $accessService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Daftar pengajuan cuti (paginate) yang boleh dilihat $viewer, bisa difilter per Amil dan
     * status.
     *
     * @param  array{amil_id?: int|null, status?: string|null}  $filters
     */
    public function list(User $viewer, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = $this->accessService->scopeLeaveRequestQuery(LeaveRequest::query(), $viewer)
            ->with('leaveType', 'amil', 'approver');

        if (! empty($filters['amil_id'])) {
            $query->where('amil_id', $filters['amil_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('created_at')->paginate($size, ['*'], 'page', $page);
    }

    public function show(LeaveRequest $leaveRequest): LeaveRequest
    {
        return $leaveRequest->loadMissing('leaveType', 'amil', 'approver');
    }

    /** Mengajukan cuti berstatus pending beserta Audit Trail, lalu memberi notifikasi ke approver. */
    public function create(Amil $amil, array $attributes, ?User $actor = null): LeaveRequest
    {
        $traceId = TraceId::current();

        if ($attributes['end_date'] < $attributes['start_date']) {
            throw ValidationException::withMessages(['end_date' => __('errors.leave.end_before_start')]);
        }

        // BR-AUD-03/04: insert + audit satu transaction. Notifikasi di luar supaya tidak
        // terkirim untuk pengajuan yang batal tersimpan.
        $leaveRequest = TransactionRetry::run(function () use ($amil, $attributes) {
            $leaveRequest = LeaveRequest::query()->create([
                'amil_id' => $amil->id,
                'leave_type_id' => $attributes['leave_type_id'],
                'start_date' => $attributes['start_date'],
                'end_date' => $attributes['end_date'],
                'status' => LeaveRequest::STATUS_PENDING,
                'reason' => $attributes['reason'],
            ]);

            $this->auditService->log('leave_request.created', $leaveRequest, null, $leaveRequest->getAttributes(), null, $amil->user_id);

            return $leaveRequest;
        });

        $recipients = $this->approverRecipients($leaveRequest);
        Notification::send($recipients, new LeaveRequestSubmittedNotification($leaveRequest, $actor?->id));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'leave_request_id' => $leaveRequest->id, 'notified_user_ids' => $recipients->pluck('id')->all()]
        );

        return $leaveRequest->loadMissing('leaveType', 'amil');
    }

    /** AC-LEAVE-05: hanya pending yang boleh dihapus (ditarik kembali), yang sudah diproses ditolak. */
    public function delete(LeaveRequest $leaveRequest): void
    {
        $traceId = TraceId::current();

        // AC-LEAVE-05: menarik kembali pengajuan pending = event `leave_request.cancelled`.
        TransactionRetry::run(function () use ($leaveRequest) {
            $locked = $this->lockPending($leaveRequest, 'errors.leave.processed_cannot_delete');

            $this->auditService->log(
                'leave_request.cancelled', $locked, $locked->getAttributes(), null, null, $locked->amil?->user_id,
            );

            $locked->delete();
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'leave_request_id' => $leaveRequest->id]
        );
    }

    public function approve(LeaveRequest $leaveRequest, User $approver): LeaveRequest
    {
        return $this->process($leaveRequest, $approver, LeaveRequest::STATUS_APPROVED, null, 'APPROVE');
    }

    public function reject(LeaveRequest $leaveRequest, User $approver, string $rejectionReason): LeaveRequest
    {
        return $this->process($leaveRequest, $approver, LeaveRequest::STATUS_REJECTED, $rejectionReason, 'REJECT');
    }

    /**
     * Menyetujui atau menolak pengajuan yang masih pending, dengan row lock supaya tidak diproses
     * dua kali. Pemohon diberi notifikasi.
     */
    private function process(LeaveRequest $leaveRequest, User $approver, string $status, ?string $rejectionReason, string $function): LeaveRequest
    {
        $traceId = TraceId::current();

        $leaveRequest = TransactionRetry::run(function () use ($leaveRequest, $approver, $status, $rejectionReason) {
            $locked = $this->lockPending($leaveRequest, 'errors.leave.already_processed');

            $locked->update([
                'status' => $status,
                'approver_user_id' => $approver->id,
                'rejection_reason' => $rejectionReason,
            ]);

            $changes = $locked->getChanges();
            unset($changes['updated_at']);

            // BR-ACT-10: getPrevious() = nilai sebelum update, hanya field yang berubah.
            $this->auditService->log(
                $status === LeaveRequest::STATUS_APPROVED ? 'leave_request.approved' : 'leave_request.rejected',
                $locked,
                array_intersect_key($locked->getPrevious(), $changes),
                $changes,
                $rejectionReason,
                $locked->amil?->user_id,
            );

            return $locked;
        });

        $leaveRequest = $leaveRequest->fresh()->loadMissing('leaveType', 'amil.user', 'approver');
        $leaveRequest->amil->user?->notify(new LeaveRequestDecidedNotification($leaveRequest, $approver->id));

        Log::channel($this->channelLog)->info(
            $this->headerLog.$function.' => '.$traceId.' => process : SUCCESS',
            ['trace_id' => $traceId, 'leave_request_id' => $leaveRequest->id, 'approver_user_id' => $approver->id]
        );

        return $leaveRequest;
    }

    /**
     * §25 D-14 (docs/prd/feature/09-audit-trail.md): status dibaca ulang dengan lockForUpdate()
     * di dalam transaction, bukan dari model yang dimuat sebelumnya, supaya dua keputusan
     * bersamaan menghasilkan satu proses dan satu baris audit; yang kedua mendapat 409.
     * Wajib dipanggil di dalam TransactionRetry::run().
     */
    private function lockPending(LeaveRequest $leaveRequest, string $conflictMessageKey): LeaveRequest
    {
        $locked = LeaveRequest::query()->whereKey($leaveRequest->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->isProcessed()) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __($conflictMessageKey)),
            ]], 409));
        }

        return $locked;
    }

    /** BR-LEAVE-02 + fallback (lihat docblock class). */
    public function canApprove(LeaveRequest $leaveRequest, User $user): bool
    {
        $resolved = $this->resolveApprover($leaveRequest->amil);

        if ($resolved && $resolved->is($user)) {
            return true;
        }

        return $user->hasPermissionTo('leave.manage', 'web')
            && $this->accessService->canAccessAmil($user, $leaveRequest->amil);
    }

    /**
     * Penerima Notifikasi pengajuan cuti (PRD 21 Q3): approver hasil resolveApprover(); kalau
     * tidak ada, semua pemegang `leave.manage` yang boleh mengakses Amil pemohon (sama
     * dengan fallback di canApprove()).
     *
     * @return Collection<int, User>
     */
    public function approverRecipients(LeaveRequest $leaveRequest): Collection
    {
        $resolved = $this->resolveApprover($leaveRequest->amil);

        if ($resolved) {
            return collect([$resolved]);
        }

        // Model Permission (bukan nama) supaya scope tidak mencari di guard request (`sanctum`).
        $permission = Permission::query()->where('name', 'leave.manage')->where('guard_name', 'web')->first();

        if ($permission === null) {
            return collect();
        }

        return User::query()->permission($permission)->get()
            ->filter(fn (User $user) => $this->accessService->canAccessAmil($user, $leaveRequest->amil))
            ->values();
    }

    /**
     * Mencari approver: pemegang assignment utama di unit pemohon, lalu naik ke unit di atasnya
     * sampai ketemu. Null kalau tidak ada.
     */
    public function resolveApprover(Amil $requesterAmil): ?User
    {
        $primaryAssignment = $requesterAmil->assignments()
            ->where('amil_assignments.is_primary', true)
            ->where('amil_assignments.status', 'active')
            ->first();

        if (! $primaryAssignment) {
            return null;
        }

        $unitIds = collect([$primaryAssignment->organization_unit_id])->merge(
            OrganizationUnitClosure::query()
                ->where('descendant_id', $primaryAssignment->organization_unit_id)
                ->where('depth', '>', 0)
                ->orderBy('depth')
                ->pluck('ancestor_id')
        );

        foreach ($unitIds as $unitId) {
            $holderAssignment = AmilAssignment::query()
                ->where('organization_unit_id', $unitId)
                ->where('is_primary', true)
                ->where('status', 'active')
                ->whereHas('organizationMember', function ($query) use ($requesterAmil) {
                    $query->where('amil_id', '!=', $requesterAmil->id);
                })
                ->with('organizationMember.amil.user')
                ->first();

            if ($holderAssignment) {
                return $holderAssignment->organizationMember->amil->user;
            }
        }

        return null;
    }
}
