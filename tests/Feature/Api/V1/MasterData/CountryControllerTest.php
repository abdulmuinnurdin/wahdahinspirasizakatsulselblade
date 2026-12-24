<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\Country\Country;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class CountryControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'country.view', 'country.create', 'country.update', 'country.manage',
    ];

    public function test_guest_cannot_list_countries(): void
    {
        $this->getJson('/api/v1/countries', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_country(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'countries',
                'attributes' => ['code' => 'ID', 'name' => 'Indonesia'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/countries', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'countries')
            ->assertJsonPath('data.attributes.code', 'ID');

        $this->assertDatabaseHas('countries', ['code' => 'ID', 'name' => 'Indonesia']);

        $this->recordApiExample('v1', 'Countries', 'Create Country', 'POST', '/api/v1/countries', $response, $payload);
    }

    public function test_duplicate_code_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Country::factory()->create(['code' => 'ID']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/countries', [
                'data' => [
                    'type' => 'countries',
                    'attributes' => ['code' => 'ID', 'name' => 'Indonesia Lain'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/code');
    }

    public function test_authenticated_user_can_list_countries(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Country::factory()->create(['code' => 'ID', 'name' => 'Indonesia']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/countries', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Countries', 'List Countries', 'GET', '/api/v1/countries', $response);
    }

    public function test_authenticated_user_can_show_country(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create(['code' => 'ID', 'name' => 'Indonesia']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/countries/{$country->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $country->id);

        $this->recordApiExample('v1', 'Countries', 'Show Country', 'GET', '/api/v1/countries/{id}', $response);
    }

    public function test_authenticated_user_can_update_country(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create(['code' => 'ID', 'name' => 'Indonesia']);

        $payload = [
            'data' => [
                'type' => 'countries',
                'attributes' => ['name' => 'Republik Indonesia'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/countries/{$country->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Republik Indonesia');

        $this->recordApiExample('v1', 'Countries', 'Update Country', 'PATCH', '/api/v1/countries/{id}', $response, $payload);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.countries' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        Country::factory()->count(7)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/countries', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name_or_code(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Country::factory()->create(['code' => 'ID', 'name' => 'Indonesia']);
        Country::factory()->create(['code' => 'MY', 'name' => 'Malaysia']);
        Country::factory()->create(['code' => 'SG', 'name' => 'Singapura']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/countries?filter[search]=indo', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'ID');

        $responseByCode = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/countries?filter[search]=MY', ['Accept' => self::MEDIA_TYPE]);

        $responseByCode->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'MY');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $country = Country::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/countries/{$country->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Countries', 'Deactivate Country', 'POST', '/api/v1/countries/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/countries/{$country->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Countries', 'Activate Country', 'POST', '/api/v1/countries/{id}/activate', $activateResponse);
    }

    public function test_user_without_permission_cannot_create_country(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/countries', [
                'data' => [
                    'type' => 'countries',
                    'attributes' => ['code' => 'ID', 'name' => 'Indonesia'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    /** PRD 18 (docs/prd/feature/18-master-data-code-auto-generate.md) BR-CODE-04: root, sequential polos. */
    public function test_next_code_endpoint_returns_sequential_code_without_prefix(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Country::factory()->create(['code' => '0001']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/countries/next-code', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', '0002');
    }
}
