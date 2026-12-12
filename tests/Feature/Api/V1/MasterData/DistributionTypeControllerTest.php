<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\DistributionType\DistributionType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class DistributionTypeControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'distribution-type.view', 'distribution-type.create', 'distribution-type.update', 'distribution-type.manage',
    ];

    public function test_guest_cannot_list_distribution_types(): void
    {
        $this->getJson('/api/v1/distribution-types', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_distribution_type(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/distribution-types', [
                'data' => [
                    'type' => 'distribution-types',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_distribution_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'distribution-types',
                'attributes' => ['name' => 'Pendistribusian'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/distribution-types', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'distribution-types')
            ->assertJsonPath('data.attributes.name', 'Pendistribusian');

        $this->assertDatabaseHas('distribution_types', ['name' => 'Pendistribusian']);

        $this->recordApiExample('v1', 'Distribution Types', 'Create Distribution Type', 'POST', '/api/v1/distribution-types', $response, $payload);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DistributionType::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/distribution-types', [
                'data' => [
                    'type' => 'distribution-types',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_authenticated_user_can_list_distribution_types(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DistributionType::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/distribution-types', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Distribution Types', 'List Distribution Types', 'GET', '/api/v1/distribution-types', $response);
    }

    public function test_authenticated_user_can_show_distribution_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $distributionType = DistributionType::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/distribution-types/{$distributionType->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $distributionType->id);

        $this->recordApiExample('v1', 'Distribution Types', 'Show Distribution Type', 'GET', '/api/v1/distribution-types/{id}', $response);
    }

    public function test_authenticated_user_can_update_distribution_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $distributionType = DistributionType::factory()->create(['name' => 'Pendistribusian']);

        $payload = [
            'data' => [
                'type' => 'distribution-types',
                'attributes' => ['name' => 'Pendayagunaan'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/distribution-types/{$distributionType->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Pendayagunaan');

        $this->recordApiExample('v1', 'Distribution Types', 'Update Distribution Type', 'PATCH', '/api/v1/distribution-types/{id}', $response, $payload);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.distribution_types' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        DistributionType::factory()->count(7)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/distribution-types', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DistributionType::factory()->create(['name' => 'Pendistribusian']);
        DistributionType::factory()->create(['name' => 'Pendayagunaan']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/distribution-types?filter[search]=distribusi', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Pendistribusian');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $distributionType = DistributionType::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/distribution-types/{$distributionType->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Distribution Types', 'Deactivate Distribution Type', 'POST', '/api/v1/distribution-types/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/distribution-types/{$distributionType->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Distribution Types', 'Activate Distribution Type', 'POST', '/api/v1/distribution-types/{id}/activate', $activateResponse);
    }
}
