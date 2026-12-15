<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\EmploymentType\EmploymentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class EmploymentTypeControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'employment-type.view', 'employment-type.create', 'employment-type.update', 'employment-type.manage',
    ];

    public function test_guest_cannot_list_employment_types(): void
    {
        $this->getJson('/api/v1/employment-types', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_employment_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = ['data' => ['type' => 'employment-types', 'attributes' => ['code' => 'TETAP', 'name' => 'Tetap']]];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/employment-types', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.code', 'TETAP');

        $this->recordApiExample('v1', 'Employment Types', 'Create Employment Type', 'POST', '/api/v1/employment-types', $response, $payload);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        EmploymentType::factory()->create(['code' => 'TETAP']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/employment-types', [
                'data' => ['type' => 'employment-types', 'attributes' => ['code' => 'TETAP', 'name' => 'Tetap Lain']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $employmentType = EmploymentType::factory()->create(['is_active' => true]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/employment-types/{$employmentType->id}/deactivate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/employment-types/{$employmentType->id}/activate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);
    }

    public function test_no_destroy_route_is_registered(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $employmentType = EmploymentType::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/employment-types/{$employmentType->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);
    }

    public function test_user_without_permission_cannot_create_employment_type(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/employment-types', [
                'data' => ['type' => 'employment-types', 'attributes' => ['code' => 'TETAP', 'name' => 'Tetap']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }
}
