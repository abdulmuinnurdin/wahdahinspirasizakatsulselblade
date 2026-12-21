<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\User;
use App\Support\TraceId;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/** Orkestrasi Attendance (.prd/feature/11-attendance.md). BR-ATT-02: input manual, tanpa hardware. */
class AttendanceService
{
    protected $headerLog = '[AttendanceService] => ';

    protected $channelLog = 'frontend';

    public function checkIn(AmilAssignment $assignment): AmilAttendance
    {
        $this->assertAssignmentActive($assignment);

        $traceId = TraceId::current();

        $attendance = $this->upsertToday($assignment, now()->toDateString(), [
            'status' => AmilAttendance::STATUS_HADIR,
            'jam_masuk' => now()->format('H:i:s'),
        ]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CHECK_IN => '.$traceId.' => checkIn : SUCCESS',
            ['trace_id' => $traceId, 'amil_assignment_id' => $assignment->id, 'amil_attendance_id' => $attendance->id]
        );

        return $attendance;
    }

    public function checkOut(AmilAssignment $assignment): AmilAttendance
    {
        $this->assertAssignmentActive($assignment);

        $traceId = TraceId::current();

        $attendance = $this->upsertToday($assignment, now()->toDateString(), [
            'jam_pulang' => now()->format('H:i:s'),
        ]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CHECK_OUT => '.$traceId.' => checkOut : SUCCESS',
            ['trace_id' => $traceId, 'amil_assignment_id' => $assignment->id, 'amil_attendance_id' => $attendance->id]
        );

        return $attendance;
    }

    /** FR-ATT-02: izin/sakit/alpha, tanpa jam masuk/pulang. */
    public function recordNonAttendance(AmilAssignment $assignment, string $status, string $tanggal, ?string $keterangan): AmilAttendance
    {
        $this->assertAssignmentActive($assignment);

        $traceId = TraceId::current();

        $attendance = $this->upsertToday($assignment, $tanggal, [
            'status' => $status,
            'keterangan' => $keterangan,
            'jam_masuk' => null,
            'jam_pulang' => null,
        ]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'RECORD_NON_ATTENDANCE => '.$traceId.' => recordNonAttendance : SUCCESS',
            ['trace_id' => $traceId, 'amil_assignment_id' => $assignment->id, 'status' => $status]
        );

        return $attendance;
    }

    public function __construct(private readonly OrganizationUnitAccessService $accessService) {}

    /** @param array{amil_assignment_id?: int|null} $filters */
    public function list(User $viewer, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = $this->accessService->scopeAttendanceQuery(AmilAttendance::query(), $viewer)->with('amilAssignment');

        if (! empty($filters['amil_assignment_id'])) {
            $query->where('amil_assignment_id', $filters['amil_assignment_id']);
        }

        return $query->orderByDesc('tanggal')->paginate($size, ['*'], 'page', $page);
    }

    public function show(AmilAttendance $amilAttendance): AmilAttendance
    {
        return $amilAttendance->loadMissing('amilAssignment');
    }

    /**
     * BR-ATT-04: find-or-create manual (bukan firstOrCreate) supaya pencarian whereDate
     * konsisten lepas dari cast kolom. Race-safe: dua request check-in/non-attendance
     * bersamaan pada assignment+tanggal yang sama bisa sama-sama lolos cek "belum ada"
     * (TOCTOU) sebelum salah satu insert — unique constraint DB (BR-ATT-04) akan menolak
     * yang kedua dengan QueryException, DITANGKAP di sini lalu di-refetch+update record
     * yang menang race, bukan dibiarkan jadi 500 mentah ke client.
     */
    private function upsertToday(AmilAssignment $assignment, string $tanggal, array $attributes): AmilAttendance
    {
        $attendance = $this->findByAssignmentAndDate($assignment, $tanggal);

        if ($attendance) {
            $attendance->update($attributes);

            return $attendance;
        }

        try {
            return AmilAttendance::query()->create(array_merge([
                'amil_assignment_id' => $assignment->id,
                'tanggal' => $tanggal,
                'status' => AmilAttendance::STATUS_HADIR,
            ], $attributes));
        } catch (QueryException $e) {
            if (! $this->isUniqueConstraintViolation($e)) {
                throw $e;
            }

            $attendance = $this->findByAssignmentAndDate($assignment, $tanggal);

            abort_if($attendance === null, 500, 'Attendance record tidak ditemukan setelah unique constraint violation.');

            $attendance->update($attributes);

            return $attendance;
        }
    }

    private function findByAssignmentAndDate(AmilAssignment $assignment, string $tanggal): ?AmilAttendance
    {
        return AmilAttendance::query()
            ->where('amil_assignment_id', $assignment->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
    }

    /** SQLSTATE 23000 (integrity constraint violation) mencakup unique violation di MySQL (1062) dan SQLite. */
    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        return ($e->getCode() === '23000') || (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062);
    }

    /** AC-ATT-02: assignment yang sudah berakhir tidak boleh dipakai absen. */
    private function assertAssignmentActive(AmilAssignment $assignment): void
    {
        if ($assignment->status !== AmilAssignment::STATUS_ACTIVE) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __('errors.assignment.ended_for_attendance')),
            ]], 409));
        }
    }
}
