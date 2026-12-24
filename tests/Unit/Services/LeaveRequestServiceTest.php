<?php

namespace Tests\Unit\Services;

use App\Http\Services\LeaveRequestService;
use App\Http\Services\NotificationService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Notifications\LeaveRequestDecidedNotification;
use App\Notifications\LeaveRequestSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Notifikasi cuti (docs/prd/feature/21-notification-locale-web-android.md Q3, Q7). */
class LeaveRequestServiceTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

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

    private function attributes(): array
    {
        return [
            'leave_type_id' => LeaveType::factory()->create()->id,
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-06',
            'reason' => 'Acara keluarga',
        ];
    }

    public function test_submitted_leave_notifies_resolved_approver_only(): void
    {
        Notification::fake();
        $unit = OrganizationUnit::factory()->create();
        $requester = $this->primaryAmilIn($unit);
        $approver = $this->primaryAmilIn($unit);
        $hrAdmin = $this->userWithPermissions(['leave.manage']);

        app(LeaveRequestService::class)->create($requester, $this->attributes(), $requester->user);

        Notification::assertSentTo($approver->user, LeaveRequestSubmittedNotification::class);
        Notification::assertNotSentTo($hrAdmin, LeaveRequestSubmittedNotification::class);
    }

    public function test_submitted_leave_falls_back_to_leave_managers_when_no_approver(): void
    {
        Notification::fake();
        $requester = $this->primaryAmilIn(OrganizationUnit::factory()->create());
        $hrAdmin = $this->userWithPermissions(['leave.manage']);
        $otherUser = $this->userWithPermissions(['leave.view']);

        app(LeaveRequestService::class)->create($requester, $this->attributes(), $requester->user);

        Notification::assertSentTo($hrAdmin, LeaveRequestSubmittedNotification::class);
        Notification::assertNotSentTo($otherUser, LeaveRequestSubmittedNotification::class);
    }

    public function test_leave_manager_who_submits_for_amil_does_not_notify_self(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        $hrAdmin = $this->userWithPermissions(['leave.manage']);

        app(LeaveRequestService::class)->create($amil, $this->attributes(), $hrAdmin);

        Notification::assertNotSentTo($hrAdmin, LeaveRequestSubmittedNotification::class);
    }

    public function test_approval_notifies_requester_rendered_in_requester_language(): void
    {
        $unit = OrganizationUnit::factory()->create();
        $requester = $this->primaryAmilIn($unit);
        $requester->user->update(['language' => 'en']);
        $approver = $this->primaryAmilIn($unit);
        $leaveRequest = LeaveRequest::factory()->create([
            'amil_id' => $requester->id,
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-06',
        ]);

        app(LeaveRequestService::class)->approve($leaveRequest, $approver->user);

        $notification = $requester->user->notifications()->sole();
        $this->assertSame('leave.approved', $notification->type);
        $this->assertSame(0, $approver->user->notifications()->count());

        app()->setLocale('en');
        $presented = app(NotificationService::class)->present($notification->data);
        $this->assertStringContainsString('from 4 January 2027 to 6 January 2027 was approved by '.$approver->user->name, $presented['body']);
    }

    public function test_rejection_notifies_requester_with_reason(): void
    {
        Notification::fake();
        $requester = Amil::factory()->create();
        $approver = User::factory()->create();
        $leaveRequest = LeaveRequest::factory()->create(['amil_id' => $requester->id]);

        app(LeaveRequestService::class)->reject($leaveRequest, $approver, 'Kuota habis');

        Notification::assertSentTo($requester->user, LeaveRequestDecidedNotification::class, function (LeaveRequestDecidedNotification $notification) {
            return $notification->notificationType() === 'leave.rejected'
                && $notification->payload()['body']['params']['reason'] === 'Kuota habis';
        });
    }
}
