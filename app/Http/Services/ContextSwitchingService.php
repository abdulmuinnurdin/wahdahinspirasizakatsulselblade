<?php

namespace App\Http\Services;

use App\Models\AmilAssignment\AmilAssignment;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Context Switching (docs/prd/feature/07-assignment-context-switching.md §5.4). BR-CTX-09:
 * TIDAK PERNAH mengubah role/permission/access scope user — murni memilih "amanah mana
 * yang sedang dipakai sebagai konteks kerja" di UI.
 */
class ContextSwitchingService
{
    /**
     * @var string
     */
    protected $headerLog = '[ContextSwitchingService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    /**
     * Menentukan assignment yang menjadi konteks kerja user: pilihan terakhir, lalu assignment
     * utama. Tanpa keduanya, `needs_manual_selection` menandakan user harus memilih.
     *
     * @return array{assignment: ?AmilAssignment, needs_manual_selection: bool}
     */
    public function resolveActiveAssignment(User $user): array
    {
        $activeAssignments = $this->activeAssignmentsFor($user);

        // BR-CTX-05: last_active_assignment_id masih valid (aktif + milik user ini) -> pakai itu.
        if ($user->last_active_assignment_id) {
            $lastActive = $activeAssignments->firstWhere('id', $user->last_active_assignment_id);

            if ($lastActive) {
                return ['assignment' => $lastActive, 'needs_manual_selection' => false];
            }
        }

        // BR-CTX-06: fallback ke primary assignment aktif.
        $primary = $activeAssignments->firstWhere('is_primary', true);

        if ($primary) {
            return ['assignment' => $primary, 'needs_manual_selection' => false];
        }

        // BR-CTX-07: ada assignment aktif tapi tidak ada primary -> user pilih manual.
        // BR-CTX-08: tidak ada assignment aktif sama sekali -> tanpa konteks amanah.
        return ['assignment' => null, 'needs_manual_selection' => $activeAssignments->isNotEmpty()];
    }

    /** FR-CTX-03: BR-CTX-01/02 — validasi kepemilikan + status sebelum switch. */
    public function switchActiveAssignment(User $user, int $assignmentId): AmilAssignment
    {
        $traceId = TraceId::current();

        $assignment = $this->activeAssignmentsFor($user)->firstWhere('id', $assignmentId);

        if (! $assignment) {
            throw ValidationException::withMessages(['assignment_id' => __('errors.assignment.context_invalid')]);
        }

        TransactionRetry::run(function () use ($user, $assignment) {
            // fill()+isDirty(), bukan getChanges() setelah update(): getChanges() masih memuat
            // perubahan save sebelumnya kalau save ini tidak mengubah apa pun.
            $user->fill(['last_active_assignment_id' => $assignment->id]);

            // Pindah ke assignment yang sudah aktif tidak mengubah apa pun -> tidak dicatat.
            if (! $user->isDirty('last_active_assignment_id')) {
                return;
            }

            // BR-ACT-10: nilai sebelum perubahan diambil sebelum save().
            $old = ['last_active_assignment_id' => $user->getOriginal('last_active_assignment_id')];
            $user->save();

            // Di-resolve saat dipakai, bukan constructor injection: AuditService ->
            // AuditOwnerUnitResolver -> ContextSwitchingService akan jadi dependency melingkar.
            // Unit Pemilik Log = unit assignment tujuan, tidak bergantung pada instance Auth::user()
            // yang mungkin masih memegang last_active_assignment_id lama.
            app(AuditService::class)->log(
                'user.active_assignment.switched',
                $user,
                $old,
                ['last_active_assignment_id' => $assignment->id],
                null,
                $user->id,
                (int) $assignment->organization_unit_id,
            );
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SWITCH => '.$traceId.' => switchActiveAssignment : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'amil_assignment_id' => $assignment->id]
        );

        return $assignment;
    }

    /**
     * Semua assignment aktif milik user, atau collection kosong kalau user bukan Amil.
     *
     * @return Collection<int, AmilAssignment>
     */
    public function activeAssignmentsFor(User $user): Collection
    {
        if (! $user->amil) {
            return collect();
        }

        // Qualify dengan nama tabel: hasManyThrough join organization_members +
        // amil_assignments, keduanya punya kolom `status` -> ambigu kalau tidak di-qualify.
        return $user->amil->assignments()
            ->where('amil_assignments.status', AmilAssignment::STATUS_ACTIVE)
            ->with('organizationUnit', 'position')
            ->get();
    }
}
