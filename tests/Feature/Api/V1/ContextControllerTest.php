<?php

namespace Tests\Feature\Api\V1;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ContextControllerTest extends TestCase
{
    use RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    public function test_guest_cannot_access_active_assignment(): void
    {
        $this->getJson('/api/v1/me/active-assignment', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    /** BR-CTX-08: tidak ada assignment aktif sama sekali -> tanpa konteks, bukan error. */
    public function test_user_without_any_assignment_gets_null_context(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me/active-assignment', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data', null)
            ->assertJsonPath('meta.needs_manual_selection', false);
    }

    /** BR-CTX-07: ada assignment aktif tapi tidak ada primary -> minta pilih manual. */
    public function test_user_with_active_assignments_but_no_primary_needs_manual_selection(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'is_primary' => false]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me/active-assignment', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data', null)
            ->assertJsonPath('meta.needs_manual_selection', true);
    }

    /** BR-CTX-06: fallback ke primary assignment aktif. */
    public function test_falls_back_to_primary_assignment(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $primary = AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'is_primary' => true]);
        AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'is_primary' => false]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me/active-assignment', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $primary->id);
    }

    /** BR-CTX-05: last_active_assignment_id masih valid -> dipakai lagi. */
    public function test_uses_last_active_assignment_if_still_valid(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $primary = AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'is_primary' => true]);
        $nonPrimary = AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'is_primary' => false]);
        $user->update(['last_active_assignment_id' => $nonPrimary->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me/active-assignment', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $nonPrimary->id);
    }

    /** BR-CTX-02: assignment yang sudah berakhir ditolak saat dipilih sebagai konteks. */
    public function test_cannot_switch_to_ended_assignment(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $ended = AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'status' => 'ended']);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/me/active-assignment', [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['assignment_id' => $ended->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    /** AC-ASG-05/BR-CTX-01: user tidak bisa memilih assignment milik amil lain. */
    public function test_cannot_switch_to_assignment_belonging_to_another_user(): void
    {
        $user = User::factory()->create();
        Amil::factory()->create(['user_id' => $user->id]);

        $otherAmil = Amil::factory()->create();
        $otherMembership = OrganizationMember::factory()->create(['amil_id' => $otherAmil->id]);
        $otherAssignment = AmilAssignment::factory()->create(['organization_member_id' => $otherMembership->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/me/active-assignment', [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['assignment_id' => $otherAssignment->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
        $this->assertNull($user->fresh()->last_active_assignment_id);
    }

    public function test_user_can_switch_to_own_active_assignment(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $membership->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/me/active-assignment', [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['assignment_id' => $assignment->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $assignment->id);

        $this->assertSame($assignment->id, $user->fresh()->last_active_assignment_id);
    }

    /** BR-CTX-09: switch tidak mengubah role/permission/access scope user. */
    public function test_switching_assignment_does_not_change_user_permissions(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'amil.view', 'guard_name' => 'web']));
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $membership->id]);

        $permissionsBefore = $user->getAllPermissions()->pluck('name')->sort()->values();

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/me/active-assignment', [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['assignment_id' => $assignment->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $permissionsAfter = $user->fresh()->getAllPermissions()->pluck('name')->sort()->values();

        $this->assertEquals($permissionsBefore, $permissionsAfter);
    }

    public function test_me_assignments_lists_only_active_assignments_of_own_amil(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'status' => 'active']);
        AmilAssignment::factory()->create(['organization_member_id' => $membership->id, 'status' => 'ended']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me/assignments', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }
}
