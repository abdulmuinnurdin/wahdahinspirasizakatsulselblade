<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\EducationLevel\EducationLevel;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class EducationLevelControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'education-level.view', 'education-level.create', 'education-level.update', 'education-level.manage',
    ];

    public function test_guest_cannot_list_education_levels(): void
    {
        $this->getJson('/api/v1/education-levels', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_education_level(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'education-levels',
                'attributes' => ['code' => 'S1', 'name' => 'S1', 'sort_order' => 5],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/education-levels', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'education-levels')
            ->assertJsonPath('data.attributes.code', 'S1');

        $this->assertDatabaseHas('education_levels', ['code' => 'S1', 'name' => 'S1']);

        $this->recordApiExample('v1', 'Education Levels', 'Create Education Level', 'POST', '/api/v1/education-levels', $response, $payload);
    }

    public function test_duplicate_code_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        EducationLevel::factory()->create(['code' => 'S1']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/education-levels', [
                'data' => ['type' => 'education-levels', 'attributes' => ['code' => 'S1', 'name' => 'S1 Lain']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/code');
    }

    public function test_authenticated_user_can_list_education_levels(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        EducationLevel::factory()->create(['code' => 'S1', 'name' => 'S1']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/education-levels', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Education Levels', 'List Education Levels', 'GET', '/api/v1/education-levels', $response);
    }

    public function test_authenticated_user_can_show_education_level(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $educationLevel = EducationLevel::factory()->create(['code' => 'S1', 'name' => 'S1']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/education-levels/{$educationLevel->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $educationLevel->id);

        $this->recordApiExample('v1', 'Education Levels', 'Show Education Level', 'GET', '/api/v1/education-levels/{id}', $response);
    }

    public function test_authenticated_user_can_update_education_level(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $educationLevel = EducationLevel::factory()->create(['code' => 'S1', 'name' => 'S1']);

        $payload = [
            'data' => ['type' => 'education-levels', 'attributes' => ['name' => 'Strata 1']],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/education-levels/{$educationLevel->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Strata 1');

        $this->recordApiExample('v1', 'Education Levels', 'Update Education Level', 'PATCH', '/api/v1/education-levels/{id}', $response, $payload);
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $educationLevel = EducationLevel::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/education-levels/{$educationLevel->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Education Levels', 'Deactivate Education Level', 'POST', '/api/v1/education-levels/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/education-levels/{$educationLevel->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Education Levels', 'Activate Education Level', 'POST', '/api/v1/education-levels/{id}/activate', $activateResponse);
    }

    /** BR-EDU-02: tidak ada endpoint hard delete untuk education level. */
    public function test_no_destroy_route_is_registered_for_education_levels(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $educationLevel = EducationLevel::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/education-levels/{$educationLevel->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);

        $this->assertDatabaseHas('education_levels', ['id' => $educationLevel->id]);
    }

    public function test_user_without_permission_cannot_create_education_level(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/education-levels', [
                'data' => ['type' => 'education-levels', 'attributes' => ['code' => 'S1', 'name' => 'S1']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_user_without_permission_cannot_list_education_levels(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/education-levels', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }
}
