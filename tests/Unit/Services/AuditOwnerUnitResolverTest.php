<?php

namespace Tests\Unit\Services;

use App\Http\Services\AuditOwnerUnitResolver;
use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\AmilCertification\AmilCertification;
use App\Models\AmilEducation\AmilEducation;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use App\Models\AmilTraining\AmilTraining;
use App\Models\Donatur\Donatur;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuditOwnerUnitResolverTest extends TestCase
{
    use RefreshDatabase;

    private AuditOwnerUnitResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = app(AuditOwnerUnitResolver::class);
    }

    public function test_organization_unit_owns_its_own_logs(): void
    {
        $unit = OrganizationUnit::factory()->create();

        $this->assertSame($unit->id, $this->resolver->forRecord($unit));
    }

    public function test_program_campaign_uses_the_unit_of_its_program(): void
    {
        $program = Program::factory()->create();
        $campaign = ProgramCampaign::factory()->create(['program_id' => $program->id]);

        $this->assertSame($program->organization_unit_id, $this->resolver->forRecord($campaign));
    }

    public function test_amil_uses_the_unit_of_its_primary_active_assignment(): void
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $member->id]);
        $primary = AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => true]);

        $this->assertSame($primary->organization_unit_id, $this->resolver->forRecord($amil));
    }

    public function test_amil_without_active_assignment_has_no_record_unit(): void
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'status' => AmilAssignment::STATUS_ENDED]);

        $this->assertNull($this->resolver->forRecord($amil));
    }

    /** @param  class-string<Model>  $model */
    #[DataProvider('amilSupportModels')]
    public function test_amil_support_data_uses_the_unit_of_its_amil(string $model): void
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => true]);
        $record = $model::factory()->create(['amil_id' => $amil->id]);

        $this->assertSame($assignment->organization_unit_id, $this->resolver->forRecord($record));
    }

    /** @return array<string, array{class-string<Model>}> */
    public static function amilSupportModels(): array
    {
        return [
            'address' => [AmilAddress::class],
            'family member' => [AmilFamilyMember::class],
            'education' => [AmilEducation::class],
            'certification' => [AmilCertification::class],
            'training' => [AmilTraining::class],
        ];
    }

    public function test_leave_request_uses_the_unit_of_the_amil_primary_active_assignment(): void
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $primary = AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => true]);
        $leaveRequest = LeaveRequest::factory()->create(['amil_id' => $amil->id]);

        $this->assertSame($primary->organization_unit_id, $this->resolver->forRecord($leaveRequest));
    }

    public function test_attendance_uses_the_unit_of_its_assignment_not_the_primary_one(): void
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => true]);
        $secondary = AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => false]);
        $attendance = AmilAttendance::factory()->create(['amil_assignment_id' => $secondary->id]);

        $this->assertSame($secondary->organization_unit_id, $this->resolver->forRecord($attendance));
    }

    public function test_donatur_uses_the_outlet_unit_of_its_outlet(): void
    {
        $donatur = Donatur::factory()->create();
        $outletUnit = OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'outlet_id' => Outlet::query()->findOrFail($donatur->outlet_id)->id,
        ]);

        $this->assertSame($outletUnit->id, $this->resolver->forRecord($donatur));
    }

    public function test_user_record_has_no_unit_of_its_own(): void
    {
        $this->assertNull($this->resolver->forRecord(User::factory()->create()));
    }
}
