<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\City\City;
use App\Models\Outlet\Outlet;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class OutletControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'outlet.view', 'outlet.create', 'outlet.update', 'outlet.manage',
    ];

    public function test_guest_cannot_list_outlets(): void
    {
        $this->getJson('/api/v1/outlets', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_outlet(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $city = City::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/outlets', [
                'data' => [
                    'type' => 'outlets',
                    'attributes' => ['city_id' => $city->id, 'code' => 'OUT01', 'name' => 'Outlet Makassar 01'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_outlet(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();

        $payload = [
            'data' => [
                'type' => 'outlets',
                'attributes' => ['city_id' => $city->id, 'code' => 'OUT01', 'name' => 'Outlet Makassar 01'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/outlets', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.relationships.city.data.id', (string) $city->id);

        $this->assertDatabaseHas('outlets', ['code' => 'OUT01', 'city_id' => $city->id]);

        $this->recordApiExample('v1', 'Outlets', 'Create Outlet', 'POST', '/api/v1/outlets', $response, $payload);
    }

    public function test_authenticated_user_can_list_outlets(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();
        Outlet::factory()->create(['city_id' => $city->id, 'code' => 'OUT01', 'name' => 'Outlet Makassar 01']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/outlets', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Outlets', 'List Outlets', 'GET', '/api/v1/outlets', $response);
    }

    public function test_authenticated_user_can_show_outlet(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();
        $outlet = Outlet::factory()->create(['city_id' => $city->id, 'code' => 'OUT01', 'name' => 'Outlet Makassar 01']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/outlets/{$outlet->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $outlet->id);

        $this->recordApiExample('v1', 'Outlets', 'Show Outlet', 'GET', '/api/v1/outlets/{id}', $response);
    }

    public function test_authenticated_user_can_update_outlet(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();
        $outlet = Outlet::factory()->create(['city_id' => $city->id, 'code' => 'OUT01', 'name' => 'Outlet Makassar 01']);

        $payload = [
            'data' => [
                'type' => 'outlets',
                'attributes' => ['name' => 'Outlet Makassar Pusat'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/outlets/{$outlet->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Outlet Makassar Pusat');

        $this->recordApiExample('v1', 'Outlets', 'Update Outlet', 'PATCH', '/api/v1/outlets/{id}', $response, $payload);
    }

    public function test_authenticated_user_can_deactivate_and_activate_outlet(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();
        $outlet = Outlet::factory()->create(['city_id' => $city->id, 'is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/outlets/{$outlet->id}/deactivate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Outlets', 'Deactivate Outlet', 'POST', '/api/v1/outlets/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/outlets/{$outlet->id}/activate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Outlets', 'Activate Outlet', 'POST', '/api/v1/outlets/{id}/activate', $activateResponse);
    }

    public function test_duplicate_code_within_same_city_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();
        Outlet::factory()->create(['city_id' => $city->id, 'code' => 'OUT01']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/outlets', [
                'data' => [
                    'type' => 'outlets',
                    'attributes' => ['city_id' => $city->id, 'code' => 'OUT01', 'name' => 'Duplikat'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.outlets' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();
        Outlet::factory()->count(7)->create(['city_id' => $city->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/outlets', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name_or_code(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $city = City::factory()->create();
        Outlet::factory()->create(['city_id' => $city->id, 'code' => 'OUT01', 'name' => 'Outlet Makassar 01']);
        Outlet::factory()->create(['city_id' => $city->id, 'code' => 'OUT02', 'name' => 'Outlet Palopo 02']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/outlets?filter[search]=makassar', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'OUT01');

        $responseByCode = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/outlets?filter[search]=OUT02', ['Accept' => self::MEDIA_TYPE]);

        $responseByCode->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'OUT02');
    }
}
