<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\ProgramCluster\ProgramCluster;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class ProgramClusterControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'program-cluster.view', 'program-cluster.create', 'program-cluster.update', 'program-cluster.manage',
    ];

    public function test_guest_cannot_list_program_clusters(): void
    {
        $this->getJson('/api/v1/program-clusters', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_program_cluster(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-clusters', [
                'data' => [
                    'type' => 'program-clusters',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_program_cluster(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'program-clusters',
                'attributes' => ['name' => 'Pendistribusian'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-clusters', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'program-clusters')
            ->assertJsonPath('data.attributes.name', 'Pendistribusian');

        $this->assertDatabaseHas('program_clusters', ['name' => 'Pendistribusian']);

        $this->recordApiExample('v1', 'Program Clusters', 'Create Program Cluster', 'POST', '/api/v1/program-clusters', $response, $payload);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        ProgramCluster::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-clusters', [
                'data' => [
                    'type' => 'program-clusters',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_authenticated_user_can_list_program_clusters(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        ProgramCluster::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/program-clusters', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Program Clusters', 'List Program Clusters', 'GET', '/api/v1/program-clusters', $response);
    }

    public function test_authenticated_user_can_show_program_cluster(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/program-clusters/{$programCluster->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $programCluster->id);

        $this->recordApiExample('v1', 'Program Clusters', 'Show Program Cluster', 'GET', '/api/v1/program-clusters/{id}', $response);
    }

    public function test_authenticated_user_can_update_program_cluster(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create(['name' => 'Pendistribusian']);

        $payload = [
            'data' => [
                'type' => 'program-clusters',
                'attributes' => ['name' => 'Pendayagunaan'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/program-clusters/{$programCluster->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Pendayagunaan');

        $this->recordApiExample('v1', 'Program Clusters', 'Update Program Cluster', 'PATCH', '/api/v1/program-clusters/{id}', $response, $payload);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.program_clusters' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        ProgramCluster::factory()->count(7)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/program-clusters', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        ProgramCluster::factory()->create(['name' => 'Pendistribusian']);
        ProgramCluster::factory()->create(['name' => 'Pendayagunaan']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/program-clusters?filter[search]=distribusi', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Pendistribusian');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programCluster = ProgramCluster::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/program-clusters/{$programCluster->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Program Clusters', 'Deactivate Program Cluster', 'POST', '/api/v1/program-clusters/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/program-clusters/{$programCluster->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Program Clusters', 'Activate Program Cluster', 'POST', '/api/v1/program-clusters/{id}/activate', $activateResponse);
    }
}
