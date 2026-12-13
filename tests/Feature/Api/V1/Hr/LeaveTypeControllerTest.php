<?php

namespace Tests\Feature\Api\V1\Hr;

use App\Models\LeaveType\LeaveType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class LeaveTypeControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['leave-type.view', 'leave-type.create', 'leave-type.update', 'leave-type.manage'];

    public function test_guest_cannot_list_leave_types(): void
    {
        $this->getJson('/api/v1/leave-types', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_leave_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/leave-types', [
                'data' => ['type' => 'leave-types', 'attributes' => ['code' => 'ANNUAL', 'name' => 'Tahunan']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)->assertJsonPath('data.attributes.code', 'ANNUAL');
        $this->assertDatabaseHas('leave_types', ['code' => 'ANNUAL']);
    }

    public function test_duplicate_code_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        LeaveType::factory()->create(['code' => 'ANNUAL']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/leave-types', [
                'data' => ['type' => 'leave-types', 'attributes' => ['code' => 'ANNUAL', 'name' => 'Lain']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/code');
    }

    public function test_user_without_permission_cannot_create_leave_type(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/leave-types', [
                'data' => ['type' => 'leave-types', 'attributes' => ['code' => 'SICK', 'name' => 'Sakit']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_deactivate_leave_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $leaveType = LeaveType::factory()->create(['is_active' => true]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/leave-types/{$leaveType->id}/deactivate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);
    }
}
