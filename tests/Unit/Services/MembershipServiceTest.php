<?php

namespace Tests\Unit\Services;

use App\Http\Services\MembershipService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MembershipServiceTest extends TestCase
{
    use RefreshDatabase;

    private MembershipService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(MembershipService::class);
    }

    public function test_create_creates_active_membership_for_amil(): void
    {
        $amil = Amil::factory()->create();

        $membership = $this->service->create($amil, ['starts_at' => now()->toDateString()]);

        $this->assertDatabaseHas('organization_members', [
            'id' => $membership->id,
            'amil_id' => $amil->id,
            'status' => OrganizationMember::STATUS_ACTIVE,
        ]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'amil.membership.created', 'auditable_id' => $membership->id]);
    }

    public function test_create_rejects_amil_that_already_has_membership(): void
    {
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        $this->expectException(ValidationException::class);

        $this->service->create($amil, []);
    }

    public function test_end_marks_membership_as_ended(): void
    {
        $membership = OrganizationMember::factory()->create(['status' => OrganizationMember::STATUS_ACTIVE]);

        $ended = $this->service->end($membership);

        $this->assertDatabaseHas('organization_members', [
            'id' => $ended->id,
            'status' => OrganizationMember::STATUS_ENDED,
        ]);
        $this->assertSame(now()->toDateString(), $ended->ends_at->toDateString());
    }

    /**
     * FR-MEM-02: satu operasi offboarding harus sekaligus meng-end assignment aktif,
     * meng-end employment aktif, dan mencabut seluruh role + access scope user terkait.
     */
    public function test_end_cascades_offboarding_assignment_employment_and_rbac_in_one_operation(): void
    {
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);
        $assignment = AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);
        $employment = AmilEmployment::factory()->create([
            'amil_id' => $amil->id,
            'status' => AmilEmployment::STATUS_ACTIVE,
        ]);

        Role::create(['name' => 'amil-role', 'guard_name' => 'web']);
        $amil->user->assignRole('amil-role');
        $userAccess = UserAccess::factory()->create(['user_id' => $amil->user_id, 'is_active' => true]);

        $this->service->end($membership);

        $this->assertDatabaseHas('amil_assignments', ['id' => $assignment->id, 'status' => AmilAssignment::STATUS_ENDED]);
        $this->assertDatabaseHas('amil_employments', ['id' => $employment->id, 'status' => AmilEmployment::STATUS_ENDED]);
        $this->assertDatabaseHas('user_accesses', ['id' => $userAccess->id, 'is_active' => false]);
        $this->assertCount(0, $amil->user->fresh()->roles);

        $this->assertDatabaseHas('audit_logs', ['event' => 'amil.assignment.ended', 'auditable_id' => $assignment->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'employment.updated', 'auditable_id' => $employment->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.role.updated', 'auditable_id' => $amil->user_id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.access.revoked', 'auditable_id' => $amil->user_id]);
    }

    public function test_end_without_active_assignment_employment_or_roles_succeeds(): void
    {
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);

        $ended = $this->service->end($membership);

        $this->assertSame(OrganizationMember::STATUS_ENDED, $ended->status);
    }

    /**
     * Mengunci atomicity FR-MEM-02: kalau salah satu langkah offboarding gagal (di sini,
     * AssignmentService::end() menolak ends_at < starts_at / BR-ASG-09), SELURUH operasi
     * (termasuk status membership) wajib rollback, bukan hanya langkah yang gagal.
     */
    public function test_end_rolls_back_entirely_when_offboarding_step_fails(): void
    {
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);
        $assignment = AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
            'starts_at' => now()->addDay()->toDateString(), // masa depan -> end() hari ini akan ditolak
        ]);

        Role::create(['name' => 'amil-role', 'guard_name' => 'web']);
        $amil->user->assignRole('amil-role');

        try {
            $this->service->end($membership);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException) {
            // diharapkan
        }

        $this->assertDatabaseHas('organization_members', ['id' => $membership->id, 'status' => OrganizationMember::STATUS_ACTIVE]);
        $this->assertDatabaseHas('amil_assignments', ['id' => $assignment->id, 'status' => AmilAssignment::STATUS_ACTIVE]);
        $this->assertCount(1, $amil->user->fresh()->roles);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'amil.membership.updated', 'auditable_id' => $membership->id]);
    }
}
