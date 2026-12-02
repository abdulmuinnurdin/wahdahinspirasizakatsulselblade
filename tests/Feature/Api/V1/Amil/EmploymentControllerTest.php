<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\EmploymentType\EmploymentType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class EmploymentControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['employment.view', 'employment.create', 'employment.manage'];

    public function test_guest_cannot_create_employment(): void
    {
        $amil = Amil::factory()->create();

        $this->postJson("/api/v1/amils/{$amil->id}/employments", [
            'data' => ['type' => 'amil-employments', 'attributes' => []],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_employment(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'employment.create', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = Amil::factory()->create();
        $employmentType = EmploymentType::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments", [
                'data' => ['type' => 'amil-employments', 'attributes' => ['employment_type_id' => $employmentType->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_user_without_permission_cannot_list_employments(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'employment.view', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = Amil::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}/employments", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_user_without_permission_cannot_end_employment(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'employment.manage', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = Amil::factory()->create();
        $employment = AmilEmployment::factory()->create(['amil_id' => $amil->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments/{$employment->id}/end", [
                'data' => ['type' => 'amil-employments', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_create_employment(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $employmentType = EmploymentType::factory()->create(['name' => 'Tetap']);

        $payload = ['data' => ['type' => 'amil-employments', 'attributes' => ['employment_type_id' => $employmentType->id]]];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.status', 'active')
            ->assertJsonPath('data.attributes.employment_type_name', 'Tetap');

        $this->recordApiExample('v1', 'Amils', 'Create Amil Employment', 'POST', '/api/v1/amils/{id}/employments', $response, $payload);
    }

    /** BR-EMP-06: maksimal 1 employment aktif per amil. */
    public function test_cannot_create_second_active_employment(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        AmilEmployment::factory()->create(['amil_id' => $amil->id]);
        $employmentType = EmploymentType::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments", [
                'data' => ['type' => 'amil-employments', 'attributes' => ['employment_type_id' => $employmentType->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('amil_employments', 1);
    }

    public function test_can_create_new_employment_after_ending_previous_one(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $oldEmployment = AmilEmployment::factory()->create(['amil_id' => $amil->id]);
        $newType = EmploymentType::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments/{$oldEmployment->id}/end", [
                'data' => ['type' => 'amil-employments', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.status', 'ended');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments", [
                'data' => ['type' => 'amil-employments', 'attributes' => ['employment_type_id' => $newType->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);
        $this->assertDatabaseCount('amil_employments', 2);
    }

    /** Test Scenario PRD 08: employment_type nonaktif tidak boleh dipilih untuk employment baru. */
    public function test_inactive_employment_type_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $employmentType = EmploymentType::factory()->create(['is_active' => false]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments", [
                'data' => ['type' => 'amil-employments', 'attributes' => ['employment_type_id' => $employmentType->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/employment_type_id');
    }

    /** FR-EMP-03: list riwayat employment (aktif + histori) milik satu amil. */
    public function test_list_employment_history_for_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        AmilEmployment::factory()->create(['amil_id' => $amil->id, 'status' => 'ended']);
        AmilEmployment::factory()->create(['amil_id' => $amil->id, 'status' => 'active']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}/employments", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 2);
    }

    /** BR-EMP-05/AC-EMP-01: mengakhiri employment tidak menghapus/mengubah histori assignment terkait. */
    public function test_ending_employment_does_not_affect_related_assignment_history(): void
    {
        $user = $this->userWithPermissions(array_merge(self::PERMISSIONS, ['assignment.view', 'assignment.create', 'assignment.manage']));
        $amil = Amil::factory()->create();
        $employment = AmilEmployment::factory()->create(['amil_id' => $amil->id]);
        $membership = \App\Models\OrganizationMember\OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = \App\Models\AmilAssignment\AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'amil_employment_id' => $employment->id,
            'status' => 'active',
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/employments/{$employment->id}/end", [
                'data' => ['type' => 'amil-employments', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $this->assertDatabaseHas('amil_assignments', [
            'id' => $assignment->id, 'status' => 'active', 'amil_employment_id' => $employment->id,
        ]);
    }

    public function test_cannot_end_employment_belonging_to_different_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amilA = Amil::factory()->create();
        $amilB = Amil::factory()->create();
        $employment = AmilEmployment::factory()->create(['amil_id' => $amilB->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amilA->id}/employments/{$employment->id}/end", [
                'data' => ['type' => 'amil-employments', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(404);
    }
}
