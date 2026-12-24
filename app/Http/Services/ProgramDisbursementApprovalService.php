<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\ProgramDisbursementApproval\ProgramDisbursementApproval;
use App\Models\User;
use App\Notifications\ProgramDisbursementNotification;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Alur approval SPP berjenjang (docs/prd/feature/16-program-management.md BR-PRG-07..11).
 *
 * - Tier = unit pengaju lalu ancestor-nya ke atas (closure table, urut `depth`),
 *   `tier_order` = depth + 1. Selalu naik sampai root (default OQ-PRG-03).
 * - Approver tier = user ber-permission `program-disbursement.approve` yang punya
 *   user_access aktif TEPAT di unit tier itu. Pengaju sendiri tidak ikut di-snapshot
 *   (tidak menyetujui SPP sendiri).
 * - Unanimous per tier (BR-PRG-08), reject siapa pun langsung final (BR-PRG-09), tier
 *   kosong di-skip + diaudit (BR-PRG-10b), approver yang kehilangan hak di-`superseded`
 *   dan diganti user yang kini berhak (BR-PRG-10c); jika tidak ada pengganti, tier
 *   di-skip (default OQ-PRG-05). Snapshot tier dikunci sejak aktif selain kasus
 *   pengganti tsb (default OQ-PRG-04).
 * - Semua mutasi di dalam TransactionRetry + lockForUpdate() baris SPP
 *   (msd-laravel-row-locking) supaya 2 approver yang klik bersamaan tidak sama-sama
 *   "melihat" tier belum lengkap / sama-sama memajukan tier.
 */
class ProgramDisbursementApprovalService
{
    public const APPROVE_PERMISSION = 'program-disbursement.approve';

    private const GUARD = 'web';

    protected $headerLog = '[ProgramDisbursementApprovalService] => ';

    protected $channelLog = 'frontend';

    public function __construct(private AuditService $auditService) {}

    /** Dipanggil DI DALAM transaction create SPP: aktifkan tier pertama yang punya approver. */
    public function startWorkflow(ProgramDisbursement $disbursement): void
    {
        $this->advanceFrom($disbursement, 0);
    }

    public function approve(ProgramDisbursement $disbursement, User $user, ?string $note): ProgramDisbursement
    {
        return $this->decide($disbursement, $user, ProgramDisbursementApproval::DECISION_APPROVED, $note, 'APPROVE');
    }

    public function reject(ProgramDisbursement $disbursement, User $user, string $note): ProgramDisbursement
    {
        return $this->decide($disbursement, $user, ProgramDisbursementApproval::DECISION_REJECTED, $note, 'REJECT');
    }

    /** BR-PRG-11: approved -> disbursed, dicatat siapa & kapan. */
    public function disburse(ProgramDisbursement $disbursement, User $user, ?string $disbursedAt): ProgramDisbursement
    {
        $traceId = TraceId::current();

        $ok = TransactionRetry::run(function () use ($disbursement, $user, $disbursedAt) {
            $locked = ProgramDisbursement::query()->lockForUpdate()->findOrFail($disbursement->id);

            if ($locked->status !== ProgramDisbursement::STATUS_APPROVED) {
                return false;
            }

            $locked->update([
                'status' => ProgramDisbursement::STATUS_DISBURSED,
                'disbursed_at' => $disbursedAt ? Carbon::parse($disbursedAt) : now(),
                'disbursed_by' => $user->id,
            ]);

            $locked->submittedBy?->notify(new ProgramDisbursementNotification($locked, 'disbursed', $user->id));

            $this->auditService->log(
                'program_disbursement.disbursed',
                $locked,
                ['status' => ProgramDisbursement::STATUS_APPROVED],
                ['status' => ProgramDisbursement::STATUS_DISBURSED, 'disbursed_at' => (string) $locked->disbursed_at],
                organizationUnitId: $locked->organization_unit_id,
            );

            return true;
        });

        if (! $ok) {
            $this->conflict(__('errors.disbursement.only_approved_can_disburse'));
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DISBURSE => '.$traceId.' => disburse : SUCCESS',
            ['trace_id' => $traceId, 'program_disbursement_id' => $disbursement->id, 'user_id' => $user->id]
        );

        return $disbursement->fresh();
    }

    /**
     * Sinkronkan tier aktif dengan kondisi permission terkini (BR-PRG-10c). Dipanggil
     * di setiap keputusan dan oleh command terjadwal `program:sync-disbursement-approvals`.
     */
    public function sync(ProgramDisbursement $disbursement): ProgramDisbursement
    {
        TransactionRetry::run(function () use ($disbursement) {
            $locked = ProgramDisbursement::query()->lockForUpdate()->findOrFail($disbursement->id);
            $this->syncCurrentTier($locked);
        });

        return $disbursement->fresh();
    }

    /** User boleh memutuskan SPP ini sekarang (AC-PRG-10) — dipakai UI untuk tombol. */
    public function canDecide(ProgramDisbursement $disbursement, User $user): bool
    {
        if (! $disbursement->isInProgress() || $disbursement->current_tier_organization_unit_id === null) {
            return false;
        }

        return $disbursement->approvals()
            ->where('organization_unit_id', $disbursement->current_tier_organization_unit_id)
            ->where('approver_user_id', $user->id)
            ->where('decision', ProgramDisbursementApproval::DECISION_PENDING)
            ->exists();
    }

    /**
     * User yang berhak menyetujui di unit ini: punya scope aktif tepat di unit itu dan permission
     * approve. Pengaju bisa dikecualikan.
     *
     * @return Collection<int, int>
     */
    public function eligibleApproverIds(int $organizationUnitId, ?int $excludeUserId): Collection
    {
        return User::query()
            ->whereHas('userAccesses', fn ($query) => $query
                ->where('organization_unit_id', $organizationUnitId)
                ->where('is_active', true))
            ->with(['userAccesses' => fn ($query) => $query->where('organization_unit_id', $organizationUnitId)])
            ->when($excludeUserId, fn ($query) => $query->whereKeyNot($excludeUserId))
            ->get()
            ->filter(fn (User $user) => $user->userAccesses->contains(fn ($access) => $access->isCurrentlyValid())
                && $user->checkPermissionTo(self::APPROVE_PERMISSION, self::GUARD))
            ->pluck('id')
            ->values();
    }

    /**
     * Mencatat keputusan approver pada tier yang berjalan. Satu penolakan menghentikan SPP;
     * persetujuan memajukan tier kalau sudah lengkap. Balas 409 kalau SPP tidak sedang diproses,
     * 403 kalau user bukan approver-nya.
     */
    private function decide(ProgramDisbursement $disbursement, User $user, string $decision, ?string $note, string $function): ProgramDisbursement
    {
        $traceId = TraceId::current();

        // Hasil dikembalikan (bukan throw di dalam closure) supaya hasil sync()
        // (superseded/pengganti/skip) tetap ter-commit walau user ditolak.
        $result = TransactionRetry::run(function () use ($disbursement, $user, $decision, $note) {
            $locked = ProgramDisbursement::query()->lockForUpdate()->findOrFail($disbursement->id);

            if (! $locked->isInProgress()) {
                return 'conflict';
            }

            $this->syncCurrentTier($locked);

            if (! $locked->isInProgress()) {
                return 'conflict';
            }

            $row = $locked->approvals()
                ->where('organization_unit_id', $locked->current_tier_organization_unit_id)
                ->where('approver_user_id', $user->id)
                ->where('decision', ProgramDisbursementApproval::DECISION_PENDING)
                ->first();

            if ($row === null) {
                return 'forbidden';
            }

            $row->update(['decision' => $decision, 'decision_note' => $note, 'decided_at' => now()]);

            if ($decision === ProgramDisbursementApproval::DECISION_REJECTED) {
                $this->finish($locked, ProgramDisbursement::STATUS_REJECTED, ['decision_note' => $note]);

                return 'ok';
            }

            if ($locked->status === ProgramDisbursement::STATUS_SUBMITTED) {
                $locked->update(['status' => ProgramDisbursement::STATUS_IN_REVIEW]);
            }

            $this->advanceIfTierComplete($locked, $row->tier_order);

            return 'ok';
        });

        if ($result === 'conflict') {
            $this->conflict(__('errors.disbursement.not_in_approval'));
        }

        if ($result === 'forbidden') {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(403, 'Forbidden', __('errors.disbursement.not_approver')),
            ]], 403));
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.$function.' => '.$traceId.' => decide : SUCCESS',
            ['trace_id' => $traceId, 'program_disbursement_id' => $disbursement->id, 'user_id' => $user->id]
        );

        return $disbursement->fresh();
    }

    /** Harus dipanggil dengan baris SPP sudah di-lock. */
    private function syncCurrentTier(ProgramDisbursement $disbursement): void
    {
        $unitId = $disbursement->current_tier_organization_unit_id;

        if (! $disbursement->isInProgress() || $unitId === null) {
            return;
        }

        $tierOrder = $this->tierOrderOf($disbursement, $unitId);
        $rows = $disbursement->approvals()->where('tier_order', $tierOrder)->get();
        $eligible = $this->eligibleApproverIds($unitId, $disbursement->submitted_by);

        $lost = $rows->where('decision', ProgramDisbursementApproval::DECISION_PENDING)
            ->reject(fn ($row) => $eligible->contains($row->approver_user_id));

        if ($lost->isEmpty()) {
            return;
        }

        foreach ($lost as $row) {
            $row->update(['decision' => ProgramDisbursementApproval::DECISION_SUPERSEDED, 'decided_at' => now()]);
        }

        $replacementIds = $eligible->diff($rows->pluck('approver_user_id'))->values();

        foreach ($replacementIds as $approverId) {
            $this->createPendingRow($disbursement, $unitId, $tierOrder, $approverId);
        }

        $this->auditService->log(
            'program_disbursement.approvers_reassigned',
            $disbursement,
            ['approver_user_ids' => $lost->pluck('approver_user_id')->values()->all()],
            ['approver_user_ids' => $replacementIds->all(), 'tier_order' => $tierOrder],
            organizationUnitId: $unitId,
        );

        $this->advanceIfTierComplete($disbursement, $tierOrder);
    }

    /** Maju ke tier berikutnya kalau tidak ada lagi keputusan yang ditunggu di tier ini. */
    private function advanceIfTierComplete(ProgramDisbursement $disbursement, int $tierOrder): void
    {
        $pending = $disbursement->approvals()
            ->where('tier_order', $tierOrder)
            ->where('decision', ProgramDisbursementApproval::DECISION_PENDING)
            ->exists();

        if ($pending) {
            return;
        }

        $hasApproved = $disbursement->approvals()
            ->where('tier_order', $tierOrder)
            ->where('decision', ProgramDisbursementApproval::DECISION_APPROVED)
            ->exists();

        if (! $hasApproved) {
            // Semua approver tier ini hilang tanpa pengganti -> skip (default OQ-PRG-05).
            $this->logSkippedTier($disbursement, (int) $disbursement->current_tier_organization_unit_id, $tierOrder);
        }

        // tier_order = depth + 1, jadi tier berikutnya mulai dari depth = $tierOrder.
        $this->advanceFrom($disbursement, $tierOrder);
    }

    /** Aktifkan tier pertama (depth >= $fromDepth) yang punya approver; tidak ada -> approved. */
    private function advanceFrom(ProgramDisbursement $disbursement, int $fromDepth): void
    {
        $tiers = OrganizationUnitClosure::query()
            ->where('descendant_id', $disbursement->organization_unit_id)
            ->where('depth', '>=', $fromDepth)
            ->orderBy('depth')
            ->get(['ancestor_id', 'depth']);

        foreach ($tiers as $tier) {
            $tierOrder = $tier->depth + 1;
            $approverIds = $this->eligibleApproverIds($tier->ancestor_id, $disbursement->submitted_by);

            if ($approverIds->isEmpty()) {
                $this->logSkippedTier($disbursement, $tier->ancestor_id, $tierOrder);

                continue;
            }

            foreach ($approverIds as $approverId) {
                $this->createPendingRow($disbursement, $tier->ancestor_id, $tierOrder, $approverId);
            }

            $disbursement->update(['current_tier_organization_unit_id' => $tier->ancestor_id]);

            return;
        }

        $this->finish($disbursement, ProgramDisbursement::STATUS_APPROVED);
    }

    /**
     * Menutup alur approval dengan status akhir, memberi notifikasi ke pengaju, dan mencatat Audit
     * Trail.
     */
    private function finish(ProgramDisbursement $disbursement, string $status, array $extra = []): void
    {
        $oldStatus = $disbursement->status;

        $disbursement->update(['status' => $status, 'current_tier_organization_unit_id' => null]);

        // Pengaju tidak pernah jadi approver SPP sendiri, jadi tidak ada Pelaku yang perlu dilewati.
        $disbursement->submittedBy?->notify(new ProgramDisbursementNotification(
            $disbursement,
            $status,
            note: $extra['decision_note'] ?? null,
        ));

        $this->auditService->log(
            'program_disbursement.'.$status,
            $disbursement,
            ['status' => $oldStatus],
            ['status' => $status] + $extra,
            organizationUnitId: $disbursement->organization_unit_id,
        );
    }

    /**
     * Baris pending dibuat tepat saat tier aktif atau saat approver pengganti masuk, jadi di
     * sinilah approver diberi Notifikasi (PRD 21 Q4). Tanpa actorId: ini tugas baru untuk
     * penerima, bukan kabar tentang aksinya sendiri.
     */
    private function createPendingRow(ProgramDisbursement $disbursement, int $unitId, int $tierOrder, int $approverId): void
    {
        ProgramDisbursementApproval::query()->create([
            'disbursement_id' => $disbursement->id,
            'organization_unit_id' => $unitId,
            'tier_order' => $tierOrder,
            'approver_user_id' => $approverId,
            'decision' => ProgramDisbursementApproval::DECISION_PENDING,
        ]);

        User::query()->find($approverId)?->notify(new ProgramDisbursementNotification($disbursement, 'approval_requested'));
    }

    private function logSkippedTier(ProgramDisbursement $disbursement, int $unitId, int $tierOrder): void
    {
        $this->auditService->log(
            'program_disbursement.tier_skipped',
            $disbursement,
            null,
            ['organization_unit_id' => $unitId, 'tier_order' => $tierOrder, 'reason' => 'no_eligible_approver'],
            organizationUnitId: $unitId,
        );
    }

    private function tierOrderOf(ProgramDisbursement $disbursement, int $unitId): int
    {
        $depth = OrganizationUnitClosure::query()
            ->where('ancestor_id', $unitId)
            ->where('descendant_id', $disbursement->organization_unit_id)
            ->value('depth');

        return (int) $depth + 1;
    }

    private function conflict(string $detail): never
    {
        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', $detail),
        ]], 409));
    }
}
