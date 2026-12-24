<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\City\City;
use App\Models\Province\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class CityControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'city.view', 'city.create', 'city.update', 'city.manage',
    ];

    public function test_guest_cannot_list_cities(): void
    {
        $this->getJson('/api/v1/cities', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_city(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $province = Province::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/cities', [
                'data' => [
                    'type' => 'cities',
                    'attributes' => ['province_id' => $province->id, 'code' => 'MKS', 'name' => 'Makassar'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_city(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();

        $payload = [
            'data' => [
                'type' => 'cities',
                'attributes' => ['province_id' => $province->id, 'code' => 'MKS', 'name' => 'Makassar'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/cities', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.relationships.province.data.id', (string) $province->id);

        $this->assertDatabaseHas('cities', ['code' => 'MKS', 'province_id' => $province->id]);

        $this->recordApiExample('v1', 'Cities', 'Create City', 'POST', '/api/v1/cities', $response, $payload);
    }

    public function test_authenticated_user_can_list_cities(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();
        City::factory()->create(['province_id' => $province->id, 'code' => 'MKS', 'name' => 'Makassar']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/cities', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Cities', 'List Cities', 'GET', '/api/v1/cities', $response);
    }

    public function test_authenticated_user_can_show_city(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();
        $city = City::factory()->create(['province_id' => $province->id, 'code' => 'MKS', 'name' => 'Makassar']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/cities/{$city->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $city->id);

        $this->recordApiExample('v1', 'Cities', 'Show City', 'GET', '/api/v1/cities/{id}', $response);
    }

    public function test_authenticated_user_can_update_city(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();
        $city = City::factory()->create(['province_id' => $province->id, 'code' => 'MKS', 'name' => 'Makassar']);

        $payload = [
            'data' => [
                'type' => 'cities',
                'attributes' => ['name' => 'Kota Makassar'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/cities/{$city->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Kota Makassar');

        $this->recordApiExample('v1', 'Cities', 'Update City', 'PATCH', '/api/v1/cities/{id}', $response, $payload);
    }

    public function test_authenticated_user_can_deactivate_and_activate_city(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();
        $city = City::factory()->create(['province_id' => $province->id, 'is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/cities/{$city->id}/deactivate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Cities', 'Deactivate City', 'POST', '/api/v1/cities/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/cities/{$city->id}/activate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Cities', 'Activate City', 'POST', '/api/v1/cities/{id}/activate', $activateResponse);
    }

    public function test_duplicate_code_within_same_province_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();
        City::factory()->create(['province_id' => $province->id, 'code' => 'MKS']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/cities', [
                'data' => [
                    'type' => 'cities',
                    'attributes' => ['province_id' => $province->id, 'code' => 'MKS', 'name' => 'Duplikat'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.cities' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();
        City::factory()->count(7)->create(['province_id' => $province->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/cities', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name_or_code(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create();
        City::factory()->create(['province_id' => $province->id, 'code' => 'MKS', 'name' => 'Makassar']);
        City::factory()->create(['province_id' => $province->id, 'code' => 'PLP', 'name' => 'Palopo']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/cities?filter[search]=makas', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'MKS');

        $responseByCode = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/cities?filter[search]=PLP', ['Accept' => self::MEDIA_TYPE]);

        $responseByCode->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'PLP');
    }

    /** PRD 18 (docs/prd/feature/18-master-data-code-auto-generate.md) BR-CODE-03: basis dari Province.code. */
    public function test_next_code_endpoint_suggests_code_based_on_province(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $province = Province::factory()->create(['code' => '0001-0001']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/cities/next-code?province_id='.$province->id, ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', '0001-0001-0001');
    }
}
