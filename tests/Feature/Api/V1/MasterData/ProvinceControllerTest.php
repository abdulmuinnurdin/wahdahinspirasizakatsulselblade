<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\Country\Country;
use App\Models\Province\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class ProvinceControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'province.view', 'province.create', 'province.update', 'province.manage',
    ];

    public function test_guest_cannot_list_provinces(): void
    {
        $this->getJson('/api/v1/provinces', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_province(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $country = Country::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/provinces', [
                'data' => [
                    'type' => 'provinces',
                    'attributes' => ['country_id' => $country->id, 'code' => 'SS', 'name' => 'Sulawesi Selatan'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_province(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();

        $payload = [
            'data' => [
                'type' => 'provinces',
                'attributes' => ['country_id' => $country->id, 'code' => 'SS', 'name' => 'Sulawesi Selatan'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/provinces', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.relationships.country.data.id', (string) $country->id);

        $this->assertDatabaseHas('provinces', ['code' => 'SS', 'country_id' => $country->id]);

        $this->recordApiExample('v1', 'Provinces', 'Create Province', 'POST', '/api/v1/provinces', $response, $payload);
    }

    public function test_authenticated_user_can_list_provinces(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        Province::factory()->create(['country_id' => $country->id, 'code' => 'SS', 'name' => 'Sulawesi Selatan']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Provinces', 'List Provinces', 'GET', '/api/v1/provinces', $response);
    }

    public function test_authenticated_user_can_show_province(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id, 'code' => 'SS', 'name' => 'Sulawesi Selatan']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/provinces/{$province->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $province->id);

        $this->recordApiExample('v1', 'Provinces', 'Show Province', 'GET', '/api/v1/provinces/{id}', $response);
    }

    public function test_authenticated_user_can_update_province(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id, 'code' => 'SS', 'name' => 'Sulawesi Selatan']);

        $payload = [
            'data' => [
                'type' => 'provinces',
                'attributes' => ['name' => 'Sulawesi Selatan Baru'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/provinces/{$province->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Sulawesi Selatan Baru');

        $this->recordApiExample('v1', 'Provinces', 'Update Province', 'PATCH', '/api/v1/provinces/{id}', $response, $payload);
    }

    public function test_authenticated_user_can_deactivate_and_activate_province(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id, 'is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/provinces/{$province->id}/deactivate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Provinces', 'Deactivate Province', 'POST', '/api/v1/provinces/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/provinces/{$province->id}/activate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Provinces', 'Activate Province', 'POST', '/api/v1/provinces/{id}/activate', $activateResponse);
    }

    public function test_duplicate_code_within_same_country_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        Province::factory()->create(['country_id' => $country->id, 'code' => 'SS']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/provinces', [
                'data' => [
                    'type' => 'provinces',
                    'attributes' => ['country_id' => $country->id, 'code' => 'SS', 'name' => 'Duplikat'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_same_code_allowed_for_different_country(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $countryA = Country::factory()->create();
        $countryB = Country::factory()->create();
        Province::factory()->create(['country_id' => $countryA->id, 'code' => 'SS']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/provinces', [
                'data' => [
                    'type' => 'provinces',
                    'attributes' => ['country_id' => $countryB->id, 'code' => 'SS', 'name' => 'Sulawesi Selatan 2'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.provinces' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        Province::factory()->count(7)->create(['country_id' => $country->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_include_country_adds_compound_document_on_list(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create(['name' => 'Indonesia']);
        $province = Province::factory()->create(['country_id' => $country->id, 'name' => 'Sulawesi Selatan']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces?include=country', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'included')
            ->assertJsonPath('included.0.type', 'countries')
            ->assertJsonPath('included.0.id', (string) $country->id)
            ->assertJsonPath('included.0.attributes.name', 'Indonesia');

        $this->recordApiExample('v1', 'Provinces', 'List Provinces With Included Country', 'GET', '/api/v1/provinces', $response);
    }

    public function test_include_country_adds_compound_document_on_show(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create(['name' => 'Indonesia']);
        $province = Province::factory()->create(['country_id' => $country->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/provinces/{$province->id}?include=country", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'included')
            ->assertJsonPath('included.0.type', 'countries')
            ->assertJsonPath('included.0.id', (string) $country->id);
    }

    public function test_included_countries_are_not_duplicated_for_same_country(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        Province::factory()->count(2)->create(['country_id' => $country->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces?include=country', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'included');
    }

    public function test_without_include_param_response_has_no_included_member(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        Province::factory()->create(['country_id' => $country->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonMissingPath('included');
    }

    public function test_search_filter_matches_name_or_code(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create();
        Province::factory()->create(['country_id' => $country->id, 'code' => 'SS', 'name' => 'Sulawesi Selatan']);
        Province::factory()->create(['country_id' => $country->id, 'code' => 'SB', 'name' => 'Sulawesi Barat']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces?filter[search]=selatan', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'SS');

        $responseByCode = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces?filter[search]=SB', ['Accept' => self::MEDIA_TYPE]);

        $responseByCode->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'SB');
    }

    /** PRD 18 (docs/prd/feature/18-master-data-code-auto-generate.md) BR-CODE-03: basis dari Country.code. */
    public function test_next_code_endpoint_suggests_code_based_on_country(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create(['code' => '0001']);
        Province::factory()->create(['country_id' => $country->id, 'code' => '0001-0001']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/provinces/next-code?country_id='.$country->id, ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', '0001-0002');
    }
}
