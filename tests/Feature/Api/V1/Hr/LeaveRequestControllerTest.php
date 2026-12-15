<?php

namespace Tests\Feature\Api\V1\Hr;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class LeaveRequestControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['leave.view', 'leave.create', 'leave.manage'];

    /** Satu unit, requester & approver masing-masing pemegang primary assignment aktif di unit yang sama (BR-LEAVE-02). */
    private function makeRequesterAndApprover(): array
    {
        $unit = OrganizationUnit::factory()->create();

        $requesterAmil = Amil::factory()->create();
        $requesterMember = OrganizationMember::factory()->create(['amil_id' => $requesterAmil->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => $requesterMember->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => true,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);

        $approverAmil = Amil::factory()->create();
        $approverMember = OrganizationMember::factory()->create(['amil_id' => $approverAmil->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => $approverMember->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => true,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);

        return [$requesterAmil, $approverAmil->user];
    }

    public function test_guest_cannot_list_leave_requests(): void
    {
        $this->getJson('/api/v1/leave-requests', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_create_leave_request_starts_as_pending(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $leaveType = LeaveType::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/leave-requests", [
                'data' => ['type' => 'leave-requests', 'attributes' => [
                    'leave_type_id' => $leaveType->id,
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(2)->toDateString(),
                    'reason' => 'Acara keluarga',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)->assertJsonPath('data.attributes.status', 'pending');
    }

    public function test_primary_assignment_holder_in_same_unit_can_approve(): void
    {
        [$requesterAmil, $approverUser] = $this->makeRequesterAndApprover();
        $leaveType = LeaveType::factory()->create();
        $leaveRequest = LeaveRequest::factory()->create(['amil_id' => $requesterAmil->id, 'leave_type_id' => $leaveType->id]);

        $response = $this->actingAs($approverUser, 'sanctum')
            ->postJson("/api/v1/leave-requests/{$leaveRequest->id}/approve", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.attributes.status', 'approved');
    }

    public function test_non_approver_without_permission_cannot_approve(): void
    {
        [$requesterAmil] = $this->makeRequesterAndApprover();
        $leaveType = LeaveType::factory()->create();
        $leaveRequest = LeaveRequest::factory()->create(['amil_id' => $requesterAmil->id, 'leave_type_id' => $leaveType->id]);
        $this->seed(RolesAndPermissionsSeeder::class);
        $randomUser = User::factory()->create();

        $this->actingAs($randomUser, 'sanctum')
            ->postJson("/api/v1/leave-requests/{$leaveRequest->id}/approve", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_reject_without_rejection_reason_is_rejected(): void
    {
        [$requesterAmil, $approverUser] = $this->makeRequesterAndApprover();
        $leaveType = LeaveType::factory()->create();
        $leaveRequest = LeaveRequest::factory()->create(['amil_id' => $requesterAmil->id, 'leave_type_id' => $leaveType->id]);

        $this->actingAs($approverUser, 'sanctum')
            ->postJson("/api/v1/leave-requests/{$leaveRequest->id}/reject", [
                'data' => ['type' => 'leave-requests', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422);
    }

    public function test_reject_with_reason_succeeds_and_does_not_touch_membership_or_assignment(): void
    {
        [$requesterAmil, $approverUser] = $this->makeRequesterAndApprover();
        $leaveType = LeaveType::factory()->create();
        $leaveRequest = LeaveRequest::factory()->create(['amil_id' => $requesterAmil->id, 'leave_type_id' => $leaveType->id]);

        $membershipBefore = $requesterAmil->membership?->status;
        $assignmentBefore = $requesterAmil->assignments()->first()?->status;

        $response = $this->actingAs($approverUser, 'sanctum')
            ->postJson("/api/v1/leave-requests/{$leaveRequest->id}/reject", [
                'data' => ['type' => 'leave-requests', 'attributes' => ['rejection_reason' => 'Jadwal padat']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.attributes.status', 'rejected');

        $requesterAmil->refresh();
        $this->assertSame($membershipBefore, $requesterAmil->membership?->status);
        $this->assertSame($assignmentBefore, $requesterAmil->assignments()->first()?->status);
    }

    public function test_deleting_pending_leave_request_succeeds(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $leaveRequest = LeaveRequest::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/leave-requests/{$leaveRequest->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(204);

        $this->assertDatabaseMissing('leave_requests', ['id' => $leaveRequest->id]);
    }

    public function test_deleting_processed_leave_request_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $leaveRequest = LeaveRequest::factory()->create(['status' => LeaveRequest::STATUS_APPROVED]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/leave-requests/{$leaveRequest->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(409);

        $this->assertDatabaseHas('leave_requests', ['id' => $leaveRequest->id]);
    }

    public function test_approving_already_processed_leave_request_is_rejected(): void
    {
        [$requesterAmil, $approverUser] = $this->makeRequesterAndApprover();
        $leaveType = LeaveType::factory()->create();
        $leaveRequest = LeaveRequest::factory()->create([
            'amil_id' => $requesterAmil->id, 'leave_type_id' => $leaveType->id, 'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($approverUser, 'sanctum')
            ->postJson("/api/v1/leave-requests/{$leaveRequest->id}/approve", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(409);
    }
}
