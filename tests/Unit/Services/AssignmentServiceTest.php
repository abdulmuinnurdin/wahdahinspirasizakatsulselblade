<?php

namespace Tests\Unit\Services;

use App\Http\Services\AssignmentService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Position\Position;
use App\Models\PositionEligibleUnitType\PositionEligibleUnitType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private AssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AssignmentService::class);
    }

    public function test_create_assignment_for_amil_with_active_membership(): void
    {
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);
        $unit = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY]);
        $position = Position::factory()->create();

        $assignment = $this->service->create($amil, [
            'organization_unit_id' => $unit->id,
            'position_id' => $position->id,
        ]);

        $this->assertDatabaseHas('amil_assignments', [
            'id' => $assignment->id,
            'organization_unit_id' => $unit->id,
            'position_id' => $position->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
            'is_primary' => false,
        ]);
    }

    public function test_create_rejects_amil_without_active_membership(): void
    {
        $amil = Amil::factory()->create();
        $unit = OrganizationUnit::factory()->create();
        $position = Position::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create($amil, [
            'organization_unit_id' => $unit->id,
            'position_id' => $position->id,
        ]);
    }

    public function test_create_rejects_position_not_eligible_for_unit_type(): void
    {
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);

        $position = Position::factory()->create();
        PositionEligibleUnitType::factory()->create([
            'position_id' => $position->id,
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
        ]);

        $countryUnit = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY]);

        $this->expectException(ValidationException::class);

        $this->service->create($amil, [
            'organization_unit_id' => $countryUnit->id,
            'position_id' => $position->id,
        ]);
    }

    public function test_create_allows_position_without_eligibility_rows_on_any_unit_type(): void
    {
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);

        $position = Position::factory()->create();
        $provinceUnit = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE]);

        $assignment = $this->service->create($amil, [
            'organization_unit_id' => $provinceUnit->id,
            'position_id' => $position->id,
        ]);

        $this->assertDatabaseHas('amil_assignments', ['id' => $assignment->id]);
    }

    public function test_create_rejects_duplicate_active_assignment_on_same_unit(): void
    {
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);
        $unit = OrganizationUnit::factory()->create();
        $position = Position::factory()->create();

        $this->service->create($amil, ['organization_unit_id' => $unit->id, 'position_id' => $position->id]);

        $this->expectException(ValidationException::class);

        $this->service->create($amil, ['organization_unit_id' => $unit->id, 'position_id' => $position->id]);
    }

    public function test_end_marks_assignment_as_ended_with_reason(): void
    {
        $assignment = AmilAssignment::factory()->create(['status' => AmilAssignment::STATUS_ACTIVE]);

        $ended = $this->service->end($assignment, 'Resign');

        $this->assertDatabaseHas('amil_assignments', [
            'id' => $ended->id,
            'status' => AmilAssignment::STATUS_ENDED,
            'reason' => 'Resign',
        ]);
    }

    public function test_end_rejects_ends_at_before_starts_at(): void
    {
        $assignment = AmilAssignment::factory()->create([
            'status' => AmilAssignment::STATUS_ACTIVE,
            'starts_at' => now()->addDay()->toDateString(),
        ]);

        $this->expectException(ValidationException::class);

        $this->service->end($assignment, 'Reason', now()->toDateString());
    }

    public function test_set_primary_unsets_previous_primary_and_sets_new(): void
    {
        $membership = OrganizationMember::factory()->create();
        $first = AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'is_primary' => true,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);
        $second = AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'is_primary' => false,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);

        $this->service->setPrimary($second, 'Rotasi primary');

        $this->assertDatabaseHas('amil_assignments', ['id' => $first->id, 'is_primary' => false]);
        $this->assertDatabaseHas('amil_assignments', ['id' => $second->id, 'is_primary' => true]);
    }

    public function test_set_primary_rejects_ended_assignment(): void
    {
        $assignment = AmilAssignment::factory()->create(['status' => AmilAssignment::STATUS_ENDED]);

        $this->expectException(ValidationException::class);

        $this->service->setPrimary($assignment, 'Reason');
    }

    public function test_change_ends_old_assignment_and_creates_new_one_atomically(): void
    {
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => OrganizationMember::STATUS_ACTIVE]);
        $oldAssignment = AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);
        $newUnit = OrganizationUnit::factory()->create();
        $newPosition = Position::factory()->create();

        $newAssignment = $this->service->change($amil, $oldAssignment, [
            'organization_unit_id' => $newUnit->id,
            'position_id' => $newPosition->id,
        ], 'Rotasi penugasan');

        $this->assertDatabaseHas('amil_assignments', [
            'id' => $oldAssignment->id,
            'status' => AmilAssignment::STATUS_ENDED,
            'reason' => 'Rotasi penugasan',
        ]);
        $this->assertDatabaseHas('amil_assignments', [
            'id' => $newAssignment->id,
            'organization_unit_id' => $newUnit->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);
    }
}
