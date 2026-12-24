<?php

namespace Tests\Feature\Audit;

use App\Http\Services\AttendanceService;
use App\Http\Services\AuditService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\AuditLog\AuditLog;
use App\Models\OrganizationMember\OrganizationMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

/** FR-ACT-05 / §17.2 HR (docs/prd/feature/09-audit-trail.md): audit Attendance. */
class AttendanceAuditTest extends TestCase
{
    use RefreshDatabase;

    private Amil $amil;

    private AmilAssignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-01-04 08:00:00');

        $this->amil = Amil::factory()->create();
        $this->assignment = AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $this->amil->id])->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);
        $this->actingAs($this->amil->user);
    }

    private function auditFor(string $event): AuditLog
    {
        return AuditLog::query()->where('event', $event)->sole();
    }

    private function existingCheckIn(): AmilAttendance
    {
        return AmilAttendance::factory()->create([
            'amil_assignment_id' => $this->assignment->id,
            'tanggal' => '2027-01-04',
            'jam_masuk' => '08:00:00',
        ]);
    }

    public function test_check_in_logs_checked_in_event_for_the_amil_in_the_assignment_unit(): void
    {
        $attendance = app(AttendanceService::class)->checkIn($this->assignment);

        $log = $this->auditFor('attendance.checked_in');

        $this->assertSame($attendance->id, $log->auditable_id);
        $this->assertNull($log->old_values);
        $this->assertSame(AmilAttendance::STATUS_HADIR, $log->new_values['status']);
        $this->assertSame('08:00:00', $log->new_values['jam_masuk']);
        $this->assertSame($this->amil->user_id, $log->subject_user_id);
        $this->assertSame($this->assignment->organization_unit_id, $log->organization_unit_id);
    }

    public function test_check_out_logs_checked_out_event_with_value_before_change(): void
    {
        $this->existingCheckIn();
        Carbon::setTestNow('2027-01-04 17:00:00');

        app(AttendanceService::class)->checkOut($this->assignment);

        $log = $this->auditFor('attendance.checked_out');

        $this->assertSame(['jam_pulang' => null], $log->old_values);
        $this->assertSame(['jam_pulang' => '17:00:00'], $log->new_values);
    }

    public function test_recording_non_attendance_logs_recorded_event_with_only_changed_fields(): void
    {
        $this->existingCheckIn();

        app(AttendanceService::class)->recordNonAttendance($this->assignment, AmilAttendance::STATUS_SAKIT, '2027-01-04', 'Demam');

        $log = $this->auditFor('attendance.recorded');

        // assertEquals: urutan key mengikuti urutan kolom, yang tidak relevan untuk diff.
        $this->assertEquals(
            ['status' => AmilAttendance::STATUS_HADIR, 'jam_masuk' => '08:00:00', 'keterangan' => null],
            $log->old_values,
        );
        $this->assertEquals(
            ['status' => AmilAttendance::STATUS_SAKIT, 'jam_masuk' => null, 'keterangan' => 'Demam'],
            $log->new_values,
        );
    }

    public function test_repeating_the_same_record_adds_no_audit_row(): void
    {
        $service = app(AttendanceService::class);

        $service->recordNonAttendance($this->assignment, AmilAttendance::STATUS_IZIN, '2027-01-05', 'Urusan keluarga');
        $service->recordNonAttendance($this->assignment, AmilAttendance::STATUS_IZIN, '2027-01-05', 'Urusan keluarga');

        $this->assertSame(1, AuditLog::query()->where('event', 'attendance.recorded')->count());
    }

    /** BR-AUD-03/04: audit gagal ditulis -> absensi ikut batal tersimpan. */
    public function test_failed_audit_rolls_back_the_check_in(): void
    {
        $this->mock(AuditService::class)->shouldReceive('log')->andThrow(new RuntimeException('audit failed'));

        try {
            app(AttendanceService::class)->checkIn($this->assignment);
            $this->fail('Expected the check-in to fail.');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseMissing('amil_attendances', ['amil_assignment_id' => $this->assignment->id]);
    }
}
