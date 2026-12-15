<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\AsnafCategory\AsnafCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AsnafCategoryControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'asnaf-category.view', 'asnaf-category.create', 'asnaf-category.update', 'asnaf-category.manage',
    ];

    public function test_guest_cannot_list_asnaf_categories(): void
    {
        $this->getJson('/api/v1/asnaf-categories', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_asnaf_category(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/asnaf-categories', [
                'data' => [
                    'type' => 'asnaf-categories',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_asnaf_category(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'asnaf-categories',
                'attributes' => ['name' => 'Pendistribusian'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/asnaf-categories', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'asnaf-categories')
            ->assertJsonPath('data.attributes.name', 'Pendistribusian');

        $this->assertDatabaseHas('asnaf_categories', ['name' => 'Pendistribusian']);

        $this->recordApiExample('v1', 'Asnaf Categories', 'Create Asnaf Category', 'POST', '/api/v1/asnaf-categories', $response, $payload);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        AsnafCategory::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/asnaf-categories', [
                'data' => [
                    'type' => 'asnaf-categories',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_authenticated_user_can_list_asnaf_categories(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        AsnafCategory::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/asnaf-categories', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Asnaf Categories', 'List Asnaf Categories', 'GET', '/api/v1/asnaf-categories', $response);
    }

    public function test_authenticated_user_can_show_asnaf_category(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $asnafCategory = AsnafCategory::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/asnaf-categories/{$asnafCategory->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $asnafCategory->id);

        $this->recordApiExample('v1', 'Asnaf Categories', 'Show Asnaf Category', 'GET', '/api/v1/asnaf-categories/{id}', $response);
    }

    public function test_authenticated_user_can_update_asnaf_category(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $asnafCategory = AsnafCategory::factory()->create(['name' => 'Pendistribusian']);

        $payload = [
            'data' => [
                'type' => 'asnaf-categories',
                'attributes' => ['name' => 'Pendayagunaan'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/asnaf-categories/{$asnafCategory->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Pendayagunaan');

        $this->recordApiExample('v1', 'Asnaf Categories', 'Update Asnaf Category', 'PATCH', '/api/v1/asnaf-categories/{id}', $response, $payload);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.asnaf_categories' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        AsnafCategory::factory()->count(7)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/asnaf-categories', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        AsnafCategory::factory()->create(['name' => 'Pendistribusian']);
        AsnafCategory::factory()->create(['name' => 'Pendayagunaan']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/asnaf-categories?filter[search]=distribusi', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Pendistribusian');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $asnafCategory = AsnafCategory::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/asnaf-categories/{$asnafCategory->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Asnaf Categories', 'Deactivate Asnaf Category', 'POST', '/api/v1/asnaf-categories/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/asnaf-categories/{$asnafCategory->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Asnaf Categories', 'Activate Asnaf Category', 'POST', '/api/v1/asnaf-categories/{id}/activate', $activateResponse);
    }
}
