<?php

namespace Tests\Feature\Audit;

use App\Http\Services\AuditService;
use App\Http\Services\LeaveRequestService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AuditLog\AuditLog;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** FR-ACT-05 / §17.2 HR (docs/prd/feature/09-audit-trail.md): audit Leave Request. */
class LeaveRequestAuditTest extends TestCase
{
    use RefreshDatabase;

    private OrganizationUnit $unit;

    private Amil $requester;

    private User $approver;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->unit = OrganizationUnit::factory()->create();
        $this->requester = $this->primaryAmilIn($this->unit);
        $this->approver = $this->primaryAmilIn($this->unit)->user;
    }

    private function primaryAmilIn(OrganizationUnit $unit): Amil
    {
        $amil = Amil::factory()->create();
        AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $amil->id])->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => true,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);

        return $amil;
    }

    private function pendingLeave(): LeaveRequest
    {
        return LeaveRequest::factory()->create(['amil_id' => $this->requester->id])->fresh();
    }

    private function auditFor(string $event, LeaveRequest $leaveRequest): AuditLog
    {
        return AuditLog::query()->where('event', $event)->where('auditable_id', $leaveRequest->id)->sole();
    }

    public function test_creating_leave_request_logs_created_event_for_the_requester(): void
    {
        $this->actingAs($this->requester->user);

        $leaveRequest = app(LeaveRequestService::class)->create($this->requester, [
            'leave_type_id' => LeaveType::factory()->create()->id,
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-06',
            'reason' => 'Acara keluarga',
        ], $this->requester->user);

        $log = $this->auditFor('leave_request.created', $leaveRequest);

        $this->assertNull($log->old_values);
        $this->assertSame(LeaveRequest::STATUS_PENDING, $log->new_values['status']);
        $this->assertSame($this->requester->user_id, $log->subject_user_id);
        $this->assertSame($this->unit->id, $log->organization_unit_id);
    }

    public function test_withdrawing_pending_leave_request_logs_cancelled_event(): void
    {
        $leaveRequest = $this->pendingLeave();
        $this->actingAs($this->requester->user);

        app(LeaveRequestService::class)->delete($leaveRequest);

        $log = $this->auditFor('leave_request.cancelled', $leaveRequest);

        $this->assertSame(LeaveRequest::STATUS_PENDING, $log->old_values['status']);
        $this->assertNull($log->new_values);
        $this->assertSame($this->requester->user_id, $log->subject_user_id);
        $this->assertSame($this->unit->id, $log->organization_unit_id);
    }

    public function test_approving_leave_request_logs_approved_event_with_previous_values(): void
    {
        $leaveRequest = $this->pendingLeave();
        $this->actingAs($this->approver);

        app(LeaveRequestService::class)->approve($leaveRequest, $this->approver);

        $log = $this->auditFor('leave_request.approved', $leaveRequest);

        $this->assertSame(['status' => LeaveRequest::STATUS_PENDING, 'approver_user_id' => null], $log->old_values);
        $this->assertSame(['status' => LeaveRequest::STATUS_APPROVED, 'approver_user_id' => $this->approver->id], $log->new_values);
        $this->assertNull($log->reason);
        $this->assertSame($this->approver->id, $log->actor_id);
        $this->assertSame($this->requester->user_id, $log->subject_user_id);
    }

    public function test_rejecting_leave_request_logs_rejected_event_with_approver_reason(): void
    {
        $leaveRequest = $this->pendingLeave();
        $this->actingAs($this->approver);

        app(LeaveRequestService::class)->reject($leaveRequest, $this->approver, 'Jadwal penyaluran padat');

        $log = $this->auditFor('leave_request.rejected', $leaveRequest);

        $this->assertSame(LeaveRequest::STATUS_PENDING, $log->old_values['status']);
        $this->assertNull($log->old_values['rejection_reason']);
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $log->new_values['status']);
        $this->assertSame('Jadwal penyaluran padat', $log->new_values['rejection_reason']);
        $this->assertSame('Jadwal penyaluran padat', $log->reason);
    }

    /** BR-AUD-04: penghapusan gagal setelah audit ditulis -> baris audit ikut rollback. */
    public function test_failed_withdrawal_leaves_no_audit_row(): void
    {
        $leaveRequest = $this->pendingLeave();
        LeaveRequest::deleting(fn () => throw new RuntimeException('delete failed'));

        try {
            app(LeaveRequestService::class)->delete($leaveRequest);
            $this->fail('Expected the withdrawal to fail.');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseHas('leave_requests', ['id' => $leaveRequest->id]);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'leave_request.cancelled']);
    }

    /** BR-AUD-03: audit gagal ditulis -> keputusan approval ikut batal. */
    public function test_failed_audit_rolls_back_the_approval(): void
    {
        $leaveRequest = $this->pendingLeave();
        $this->mock(AuditService::class)->shouldReceive('log')->andThrow(new RuntimeException('audit failed'));

        try {
            app(LeaveRequestService::class)->approve($leaveRequest, $this->approver);
            $this->fail('Expected the approval to fail.');
        } catch (RuntimeException) {
        }

        $this->assertSame(LeaveRequest::STATUS_PENDING, $leaveRequest->fresh()->status);
    }

    /**
     * Simulasi race §25 D-14: model dimuat saat masih pending, lalu request lain memproses
     * baris yang sama sebelum service dipanggil.
     */
    private function leaveProcessedAfterLoading(): LeaveRequest
    {
        $leaveRequest = $this->pendingLeave();

        LeaveRequest::query()->whereKey($leaveRequest->id)->update([
            'status' => LeaveRequest::STATUS_APPROVED,
            'approver_user_id' => $this->approver->id,
        ]);

        return $leaveRequest;
    }

    private function assertConflict(callable $call, string $messageKey): void
    {
        try {
            $call();
            $this->fail('Expected a 409 Conflict.');
        } catch (HttpResponseException $e) {
            $response = $e->getResponse();
            $this->assertSame(409, $response->getStatusCode());
            $this->assertSame(__($messageKey), json_decode($response->getContent(), true)['errors'][0]['detail']);
        }
    }

    /** @return array<string, array{string}> */
    public static function decisions(): array
    {
        return ['approve' => ['approve'], 'reject' => ['reject']];
    }

    /** §25 D-14: keputusan kedua ditolak walaupun model yang dipegang masih pending. */
    #[DataProvider('decisions')]
    public function test_decision_on_request_processed_after_loading_is_rejected_without_second_audit(string $decision): void
    {
        $leaveRequest = $this->leaveProcessedAfterLoading();
        $otherApprover = User::factory()->create();
        $service = app(LeaveRequestService::class);

        $this->assertConflict(
            fn () => $decision === 'approve'
                ? $service->approve($leaveRequest, $otherApprover)
                : $service->reject($leaveRequest, $otherApprover, 'Terlambat'),
            'errors.leave.already_processed',
        );

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => LeaveRequest::STATUS_APPROVED,
            'approver_user_id' => $this->approver->id,
            'rejection_reason' => null,
        ]);
        $this->assertSame(0, AuditLog::query()->where('auditable_id', $leaveRequest->id)
            ->whereIn('event', ['leave_request.approved', 'leave_request.rejected'])->count());
        Notification::assertNothingSent();
    }

    /** §25 D-14: penarikan kembali ditolak kalau baris sudah diproses setelah model dimuat. */
    public function test_withdrawal_of_request_processed_after_loading_is_rejected_without_audit(): void
    {
        $leaveRequest = $this->leaveProcessedAfterLoading();

        $this->assertConflict(
            fn () => app(LeaveRequestService::class)->delete($leaveRequest),
            'errors.leave.processed_cannot_delete',
        );

        $this->assertDatabaseHas('leave_requests', ['id' => $leaveRequest->id, 'status' => LeaveRequest::STATUS_APPROVED]);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'leave_request.cancelled']);
    }

    /** Proses ulang request yang sudah disetujui tetap satu baris audit. */
    public function test_approving_twice_keeps_a_single_audit_row(): void
    {
        $leaveRequest = $this->pendingLeave();
        $service = app(LeaveRequestService::class);

        $service->approve($leaveRequest, $this->approver);

        $this->assertConflict(fn () => $service->approve($leaveRequest, $this->approver), 'errors.leave.already_processed');

        $this->auditFor('leave_request.approved', $leaveRequest);
    }
}
