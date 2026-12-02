<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Position\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AssignmentControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['assignment.view', 'assignment.create', 'assignment.manage'];

    private function amilWithActiveMembership(): Amil
    {
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => 'active']);

        return $amil->fresh();
    }

    public function test_guest_cannot_create_assignment(): void
    {
        $amil = $this->amilWithActiveMembership();

        $this->postJson("/api/v1/amils/{$amil->id}/assignments", [
            'data' => ['type' => 'amil-assignments', 'attributes' => []],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_assignment(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'assignment.create', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = $this->amilWithActiveMembership();
        $unit = OrganizationUnit::factory()->create();
        $position = Position::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['organization_unit_id' => $unit->id, 'position_id' => $position->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_user_without_permission_cannot_list_assignments(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'assignment.view', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = $this->amilWithActiveMembership();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}/assignments", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_user_without_permission_cannot_end_assignment(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'assignment.manage', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = $this->amilWithActiveMembership();
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments/{$assignment->id}/end", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['reason' => 'X']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_create_assignment(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $unit = OrganizationUnit::factory()->create();
        $position = Position::factory()->create();

        $payload = [
            'data' => ['type' => 'amil-assignments', 'attributes' => [
                'organization_unit_id' => $unit->id, 'position_id' => $position->id,
            ]],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.status', 'active')
            ->assertJsonPath('data.attributes.organization_unit_id', $unit->id);

        $this->recordApiExample('v1', 'Amils', 'Create Assignment', 'POST', '/api/v1/amils/{id}/assignments', $response, $payload);
    }

    /** BR-MEM-06: amil tanpa membership aktif tidak bisa dibuatkan assignment. */
    public function test_cannot_create_assignment_without_active_membership(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $unit = OrganizationUnit::factory()->create();
        $position = Position::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['organization_unit_id' => $unit->id, 'position_id' => $position->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    /** BR-ASG-03: maksimal 1 assignment aktif per unit yang sama. */
    public function test_cannot_create_two_active_assignments_on_same_unit(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $unit = OrganizationUnit::factory()->create();
        AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id, 'organization_unit_id' => $unit->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['organization_unit_id' => $unit->id, 'position_id' => Position::factory()->create()->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_can_have_assignments_on_different_units_simultaneously(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $unitA = OrganizationUnit::factory()->create();
        $unitB = OrganizationUnit::factory()->create();
        $position = Position::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/amils/{$amil->id}/assignments", [
            'data' => ['type' => 'amil-assignments', 'attributes' => ['organization_unit_id' => $unitA->id, 'position_id' => $position->id]],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])->assertStatus(201);

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/amils/{$amil->id}/assignments", [
            'data' => ['type' => 'amil-assignments', 'attributes' => ['organization_unit_id' => $unitB->id, 'position_id' => $position->id]],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])->assertStatus(201);

        $this->assertDatabaseCount('amil_assignments', 2);
    }

    public function test_create_assignment_with_future_starts_at_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments", [
                'data' => ['type' => 'amil-assignments', 'attributes' => [
                    'organization_unit_id' => OrganizationUnit::factory()->create()->id,
                    'position_id' => Position::factory()->create()->id,
                    'starts_at' => now()->addDay()->toDateString(),
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    /** BR-POS-04: position dengan eligibility hanya province, ditolak kalau target unit outlet. */
    public function test_assignment_rejected_when_position_not_eligible_for_unit_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $unit = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_OUTLET]);
        $position = Position::factory()->create();
        $position->eligibleUnitTypes()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['organization_unit_id' => $unit->id, 'position_id' => $position->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    /** FR-ASG-05: list seluruh assignment (aktif+histori) milik satu amil, filter status. */
    public function test_list_assignment_history_for_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id, 'status' => 'active']);
        AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id, 'status' => 'ended']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}/assignments", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 2);

        $filtered = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}/assignments?filter[status]=ended", ['Accept' => self::MEDIA_TYPE]);

        $filtered->assertStatus(200)->assertJsonPath('meta.total', 1);
    }

    /** BR-ASG-09: ends_at tidak boleh lebih awal daripada starts_at. */
    public function test_end_assignment_with_ends_at_before_starts_at_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $assignment = AmilAssignment::factory()->create([
            'organization_member_id' => $amil->membership->id,
            'starts_at' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments/{$assignment->id}/end", [
                'data' => ['type' => 'amil-assignments', 'attributes' => [
                    'reason' => 'Test', 'ends_at' => now()->subDay()->toDateString(),
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('amil_assignments', ['id' => $assignment->id, 'status' => 'active']);
    }

    public function test_end_assignment_requires_reason(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments/{$assignment->id}/end", [
                'data' => ['type' => 'amil-assignments', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/reason');
    }

    public function test_end_assignment_with_reason_succeeds(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments/{$assignment->id}/end", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['reason' => 'Pindah tugas']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.attributes.status', 'ended');
    }

    /** BR-ASG-04: maksimal 1 primary aktif, unset yang lama. */
    public function test_set_primary_unsets_previous_primary(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $assignmentA = AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id, 'is_primary' => true]);
        $assignmentB = AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments/{$assignmentB->id}/set-primary", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['reason' => 'Rotasi amanah']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.attributes.is_primary', true);

        $this->assertDatabaseHas('amil_assignments', ['id' => $assignmentA->id, 'is_primary' => false]);
        $this->assertDatabaseHas('amil_assignments', ['id' => $assignmentB->id, 'is_primary' => true]);
    }

    /** BR-ASG-06/07: change = end lama + create baru, histori lama tetap ada. */
    public function test_change_assignment_ends_old_and_creates_new(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilWithActiveMembership();
        $oldUnit = OrganizationUnit::factory()->create();
        $oldAssignment = AmilAssignment::factory()->create(['organization_member_id' => $amil->membership->id, 'organization_unit_id' => $oldUnit->id]);
        $newUnit = OrganizationUnit::factory()->create();
        $newPosition = Position::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments/{$oldAssignment->id}/change", [
                'data' => ['type' => 'amil-assignments', 'attributes' => [
                    'organization_unit_id' => $newUnit->id, 'position_id' => $newPosition->id, 'reason' => 'Mutasi',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.organization_unit_id', $newUnit->id);

        $this->assertDatabaseHas('amil_assignments', ['id' => $oldAssignment->id, 'status' => 'ended', 'reason' => 'Mutasi']);
        $this->assertDatabaseCount('amil_assignments', 2);
    }

    /** Cegah IDOR: assignment milik amil lain tidak bisa diakses lewat amil yang salah di URL. */
    public function test_cannot_end_assignment_belonging_to_different_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amilA = $this->amilWithActiveMembership();
        $amilB = $this->amilWithActiveMembership();
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $amilB->membership->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amilA->id}/assignments/{$assignment->id}/end", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['reason' => 'X']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(404);
    }
}
