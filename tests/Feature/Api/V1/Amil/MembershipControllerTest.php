<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\OrganizationMember\OrganizationMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class MembershipControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['membership.view', 'membership.create', 'membership.manage'];

    public function test_guest_cannot_create_membership(): void
    {
        $amil = Amil::factory()->create();

        $this->postJson("/api/v1/amils/{$amil->id}/membership", [
            'data' => ['type' => 'organization-members', 'attributes' => []],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_membership(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'membership.create', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = Amil::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership", [
                'data' => ['type' => 'organization-members', 'attributes' => ['starts_at' => '2026-01-01']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_user_without_permission_cannot_end_membership(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'membership.manage', 'guard_name' => 'web']);
        $user = \App\Models\User::factory()->create();
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership/end", [
                'data' => ['type' => 'organization-members', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_create_membership(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $payload = ['data' => ['type' => 'organization-members', 'attributes' => ['starts_at' => '2026-01-01']]];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.status', 'active')
            ->assertJsonPath('data.attributes.starts_at', '2026-01-01');

        $this->assertDatabaseHas('organization_members', ['amil_id' => $amil->id, 'status' => 'active']);

        $this->recordApiExample('v1', 'Amils', 'Create Membership', 'POST', '/api/v1/amils/{id}/membership', $response, $payload);
    }

    /** BR-MEM-01: satu amil maksimal satu membership. */
    public function test_amil_cannot_have_two_memberships(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership", [
                'data' => ['type' => 'organization-members', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('organization_members', 1);
    }

    /** AC-MEM-02: mengakhiri membership tidak menghapus record. */
    public function test_ending_membership_does_not_delete_record(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership/end", [
                'data' => ['type' => 'organization-members', 'attributes' => ['ends_at' => '2026-06-01']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.status', 'ended')
            ->assertJsonPath('data.attributes.ends_at', '2026-06-01');

        $this->assertDatabaseHas('organization_members', ['id' => $membership->id, 'status' => 'ended']);
    }

    /** FR-MEM-02 langkah 3: mengakhiri membership mencabut role & access scope user terhubung. */
    public function test_ending_membership_revokes_user_roles_and_access(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $targetUser = \App\Models\User::factory()->create();
        $targetUser->assignRole('super-admin');
        $amil = Amil::factory()->create(['user_id' => $targetUser->id]);
        \App\Models\UserAccess\UserAccess::factory()->create(['user_id' => $targetUser->id, 'is_active' => true]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership/end", [
                'data' => ['type' => 'organization-members', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $targetUser->refresh();
        $this->assertCount(0, $targetUser->roles);
        $this->assertDatabaseHas('user_accesses', ['user_id' => $targetUser->id, 'is_active' => false]);
    }

    /** FR-MEM-02 langkah 1 (fitur 07): mengakhiri membership auto-end seluruh assignment aktif. */
    public function test_ending_membership_auto_ends_active_assignments(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignmentA = \App\Models\AmilAssignment\AmilAssignment::factory()->create(['organization_member_id' => $membership->id]);
        $assignmentB = \App\Models\AmilAssignment\AmilAssignment::factory()->create(['organization_member_id' => $membership->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership/end", [
                'data' => ['type' => 'organization-members', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $this->assertDatabaseHas('amil_assignments', ['id' => $assignmentA->id, 'status' => 'ended', 'reason' => 'Membership diakhiri']);
        $this->assertDatabaseHas('amil_assignments', ['id' => $assignmentB->id, 'status' => 'ended', 'reason' => 'Membership diakhiri']);
    }

    /** FR-MEM-02 langkah 2 (fitur 08): mengakhiri membership auto-end employment aktif. */
    public function test_ending_membership_auto_ends_active_employment(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $employment = \App\Models\AmilEmployment\AmilEmployment::factory()->create(['amil_id' => $amil->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership/end", [
                'data' => ['type' => 'organization-members', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $this->assertDatabaseHas('amil_employments', ['id' => $employment->id, 'status' => 'ended']);
    }

    /** Test Scenario PRD 06 terakhir: kegagalan salah satu langkah offboarding membatalkan SELURUH transaction (all-or-nothing). */
    public function test_ending_membership_rolls_back_entirely_when_one_offboarding_step_fails(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = \App\Models\AmilAssignment\AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'status' => 'active',
        ]);
        \App\Models\AmilEmployment\AmilEmployment::factory()->create([
            'amil_id' => $amil->id,
            'status' => 'active',
        ]);

        $this->mock(\App\Http\Services\EmploymentService::class, function ($mock) {
            $mock->shouldReceive('end')->once()->andThrow(new \RuntimeException('simulated employment end failure'));
        });

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership/end", [
                'data' => ['type' => 'organization-members', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(500);

        $this->assertDatabaseHas('organization_members', ['id' => $membership->id, 'status' => 'active']);
        $this->assertDatabaseHas('amil_assignments', ['id' => $assignment->id, 'status' => 'active']);
    }

    public function test_ending_nonexistent_membership_returns_404(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/membership/end", [
                'data' => ['type' => 'organization-members', 'attributes' => []],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(404);
    }

    /** BR-AMIL-04/BR-MEM-07: create Amil + Membership sekaligus dalam satu transaction. */
    public function test_amil_and_membership_can_be_created_together_atomically(): void
    {
        $user = $this->userWithPermissions(['amil.view', 'amil.create', 'amil.update', 'amil.manage']);
        $targetUser = \App\Models\User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', [
                'data' => ['type' => 'amils', 'attributes' => [
                    'user_id' => $targetUser->id, 'code' => 'AMIL-X', 'full_name' => 'Budi',
                    'create_membership' => true, 'membership_starts_at' => '2026-01-01',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);

        $amilId = $response->json('data.id');
        $membership = OrganizationMember::query()->where('amil_id', $amilId)->first();
        $this->assertNotNull($membership);
        $this->assertSame('2026-01-01', $membership->starts_at->toDateString());
    }
}
