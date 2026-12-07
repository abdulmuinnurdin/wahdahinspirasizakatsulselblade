<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class ProgramFieldControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'program-field.view', 'program-field.create', 'program-field.update', 'program-field.manage',
    ];

    public function test_guest_cannot_list_program_fields(): void
    {
        $this->getJson('/api/v1/program-fields', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_program_field(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $programCluster = ProgramCluster::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-fields', [
                'data' => [
                    'type' => 'program-fields',
                    'attributes' => ['program_cluster_id' => $programCluster->id, 'name' => 'Dakwah & Advokasi'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_program_field(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create();

        $payload = [
            'data' => [
                'type' => 'program-fields',
                'attributes' => ['program_cluster_id' => $programCluster->id, 'name' => 'Dakwah & Advokasi'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-fields', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.relationships.program_cluster.data.id', (string) $programCluster->id);

        $this->assertDatabaseHas('program_fields', ['name' => 'Dakwah & Advokasi', 'program_cluster_id' => $programCluster->id]);

        $this->recordApiExample('v1', 'Program Fields', 'Create Program Field', 'POST', '/api/v1/program-fields', $response, $payload);
    }

    public function test_authenticated_user_can_list_program_fields(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create();
        ProgramField::factory()->create(['program_cluster_id' => $programCluster->id, 'name' => 'Dakwah & Advokasi']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/program-fields', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Program Fields', 'List Program Fields', 'GET', '/api/v1/program-fields', $response);
    }

    public function test_authenticated_user_can_show_program_field_with_included_cluster(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create();
        $programField = ProgramField::factory()->create(['program_cluster_id' => $programCluster->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/program-fields/{$programField->id}?include=program_cluster", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $programField->id)
            ->assertJsonPath('included.0.type', 'program-clusters');

        $this->recordApiExample('v1', 'Program Fields', 'Show Program Field', 'GET', '/api/v1/program-fields/{id}', $response);
    }

    public function test_authenticated_user_can_update_program_field(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create();
        $programField = ProgramField::factory()->create(['program_cluster_id' => $programCluster->id, 'name' => 'Dakwah & Advokasi']);

        $payload = [
            'data' => [
                'type' => 'program-fields',
                'attributes' => ['name' => 'Dakwah, Advokasi & Pembelaan'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/program-fields/{$programField->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Dakwah, Advokasi & Pembelaan');

        $this->recordApiExample('v1', 'Program Fields', 'Update Program Field', 'PATCH', '/api/v1/program-fields/{id}', $response, $payload);
    }

    public function test_duplicate_name_within_same_cluster_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create();
        ProgramField::factory()->create(['program_cluster_id' => $programCluster->id, 'name' => 'Dakwah & Advokasi']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-fields', [
                'data' => [
                    'type' => 'program-fields',
                    'attributes' => ['program_cluster_id' => $programCluster->id, 'name' => 'Dakwah & Advokasi'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programField = ProgramField::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/program-fields/{$programField->id}/deactivate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Program Fields', 'Deactivate Program Field', 'POST', '/api/v1/program-fields/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/program-fields/{$programField->id}/activate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Program Fields', 'Activate Program Field', 'POST', '/api/v1/program-fields/{id}/activate', $activateResponse);
    }
}
