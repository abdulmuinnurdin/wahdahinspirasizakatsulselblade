<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Http\Services\OrganizationUnitService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class OrganizationUnitControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    public function test_guest_cannot_list_organization_units(): void
    {
        $this->getJson('/api/v1/organization-units', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_country_unit(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $country = Country::factory()->create();

        $payload = [
            'data' => [
                'type' => 'organization-units',
                'attributes' => [
                    'unit_type' => 'country',
                    'name' => 'Indonesia',
                    'country_id' => $country->id,
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/organization-units', $payload, [
                'Content-Type' => self::MEDIA_TYPE,
                'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'organization-units')
            ->assertJsonPath('data.attributes.unit_type', 'country')
            ->assertJsonMissingPath('data.attributes.id');

        $this->assertDatabaseHas('organization_units', ['name' => 'Indonesia', 'unit_type' => 'country']);

        $this->recordApiExample('v1', 'Organization Units', 'Create Organization Unit', 'POST', '/api/v1/organization-units', $response, $payload);
    }

    public function test_create_duplicate_organization_unit_returns_422_with_pointer(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $country = Country::factory()->create();

        $attributes = [
            'unit_type' => 'country',
            'name' => 'Indonesia',
            'code' => 'ID-01',
            'country_id' => $country->id,
        ];

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/organization-units', [
            'data' => ['type' => 'organization-units', 'attributes' => $attributes],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(201);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/organization-units', [
                'data' => ['type' => 'organization-units', 'attributes' => $attributes],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.status', '422')
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');

        $this->assertDatabaseCount('organization_units', 1);
    }

    public function test_create_province_without_parent_returns_422_with_pointer(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/organization-units', [
                'data' => [
                    'type' => 'organization-units',
                    'attributes' => [
                        'unit_type' => 'province',
                        'name' => 'Sulawesi Selatan',
                    ],
                ],
            ], [
                'Content-Type' => self::MEDIA_TYPE,
                'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.status', '422')
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/parent_id');
    }

    public function test_authenticated_user_can_list_organization_units(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $this->createCountryUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/organization-units', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Organization Units', 'List Organization Units', 'GET', '/api/v1/organization-units', $response);
    }

    public function test_show_returns_single_organization_unit(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $unit = $this->createCountryUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/organization-units/{$unit->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $unit->id);

        $this->recordApiExample('v1', 'Organization Units', 'Show Organization Unit', 'GET', '/api/v1/organization-units/{id}', $response);
    }

    public function test_authenticated_user_can_update_organization_unit(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $unit = $this->createCountryUnit();

        $payload = [
            'data' => [
                'type' => 'organization-units',
                'attributes' => ['name' => 'Republik Indonesia', 'is_active' => false],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/organization-units/{$unit->id}", $payload, [
                'Content-Type' => self::MEDIA_TYPE,
                'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Republik Indonesia')
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Organization Units', 'Update Organization Unit', 'PATCH', '/api/v1/organization-units/{id}', $response, $payload);
    }

    public function test_authenticated_user_can_activate_organization_unit(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $unit = $this->createCountryUnit();
        $unit->update(['is_active' => false]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/organization-units/{$unit->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE,
                'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Organization Units', 'Activate Organization Unit', 'POST', '/api/v1/organization-units/{id}/activate', $response);
    }

    public function test_authenticated_user_can_list_ancestors_and_descendants(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $countryUnit = $this->createCountryUnit();
        $province = Province::factory()->create();

        $provinceUnit = app(OrganizationUnitService::class)->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'parent_id' => $countryUnit->id,
            'province_id' => $province->id,
        ]);

        $ancestorsResponse = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/organization-units/{$provinceUnit->id}/ancestors", ['Accept' => self::MEDIA_TYPE]);

        $ancestorsResponse->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $countryUnit->id);

        $this->recordApiExample('v1', 'Organization Units', 'Ancestors', 'GET', '/api/v1/organization-units/{id}/ancestors', $ancestorsResponse);

        $descendantsResponse = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/organization-units/{$countryUnit->id}/descendants", ['Accept' => self::MEDIA_TYPE]);

        $descendantsResponse->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $provinceUnit->id);

        $this->recordApiExample('v1', 'Organization Units', 'Descendants', 'GET', '/api/v1/organization-units/{id}/descendants', $descendantsResponse);
    }

    public function test_update_parent_to_create_circular_hierarchy_is_rejected(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $countryUnit = $this->createCountryUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/organization-units/{$countryUnit->id}", [
                'data' => [
                    'type' => 'organization-units',
                    'attributes' => [
                        'parent_id' => $countryUnit->id,
                    ],
                ],
            ], [
                'Content-Type' => self::MEDIA_TYPE,
                'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(422);
    }

    public function test_deactivate_endpoint_sets_is_active_false(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $unit = $this->createCountryUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/organization-units/{$unit->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE,
                'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->assertDatabaseHas('organization_units', ['id' => $unit->id, 'is_active' => false]);

        $this->recordApiExample('v1', 'Organization Units', 'Deactivate Organization Unit', 'POST', '/api/v1/organization-units/{id}/deactivate', $response);
    }

    public function test_user_without_permission_cannot_create_organization_unit(): void
    {
        // Seed katalog permission (produksi selalu lewat seeder ini) supaya baris
        // permission-nya ADA tapi TIDAK di-assign ke user — skenario nyata "user tanpa
        // hak", beda dari "permission belum pernah di-seed sama sekali" (itu salah konfigurasi).
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $country = Country::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/organization-units', [
                'data' => [
                    'type' => 'organization-units',
                    'attributes' => ['unit_type' => 'country', 'name' => 'Indonesia', 'country_id' => $country->id],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_user_with_permission_but_outside_access_scope_cannot_view_unit(): void
    {
        $unit = $this->createCountryUnit();

        $user = User::factory()->create();
        Permission::firstOrCreate(['name' => 'organization.view', 'guard_name' => 'web']);
        $user->givePermissionTo('organization.view');
        // Sengaja TIDAK diberi user_accesses apapun -> scope kosong (BR-ACC lolos permission, gagal scope).

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/organization-units/{$unit->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    /** PEND-ACC-01: list() WAJIB difilter accessibleUnitIds(), bukan semua data. */
    public function test_list_only_returns_units_within_province_scope(): void
    {
        Permission::firstOrCreate(['name' => 'organization.view', 'guard_name' => 'web']);
        $countryUnit = $this->createCountryUnit();
        $service = app(OrganizationUnitService::class);

        $provinceA = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi A',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);
        $provinceB = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi B',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);

        $user = User::factory()->create();
        $user->givePermissionTo('organization.view');
        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => AccessLevel::PROVINCE], ['name' => AccessLevel::PROVINCE])->id,
            'organization_unit_id' => $provinceA->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/organization-units', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 1);
        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains((string) $provinceA->id));
        $this->assertFalse($ids->contains((string) $provinceB->id));
    }

    /**
     * IDOR fix: user dengan scope sempit (hanya Provinsi A) tidak boleh membuat child
     * unit di bawah parent (Provinsi B) yang berada di luar scope-nya, walau permission
     * `organization.create` ada.
     */
    public function test_user_with_scoped_access_cannot_create_child_under_parent_outside_scope(): void
    {
        Permission::firstOrCreate(['name' => 'organization.create', 'guard_name' => 'web']);
        $countryUnit = $this->createCountryUnit();
        $service = app(OrganizationUnitService::class);

        $provinceA = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi A',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);
        $provinceB = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi B',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);

        $user = User::factory()->create();
        $user->givePermissionTo('organization.create');
        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => AccessLevel::PROVINCE], ['name' => AccessLevel::PROVINCE])->id,
            'organization_unit_id' => $provinceA->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/organization-units', [
                'data' => [
                    'type' => 'organization-units',
                    'attributes' => [
                        'unit_type' => 'city',
                        'name' => 'Kota di Provinsi B',
                        'parent_id' => $provinceB->id,
                        'city_id' => City::factory()->create(['province_id' => $provinceB->province_id])->id,
                    ],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    /** Pasangan kasus positif dari test di atas: parent di DALAM scope tetap berhasil. */
    public function test_user_with_scoped_access_can_create_child_under_parent_within_scope(): void
    {
        Permission::firstOrCreate(['name' => 'organization.create', 'guard_name' => 'web']);
        $countryUnit = $this->createCountryUnit();
        $service = app(OrganizationUnitService::class);

        $provinceA = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi A',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);

        $user = User::factory()->create();
        $user->givePermissionTo('organization.create');
        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => AccessLevel::PROVINCE], ['name' => AccessLevel::PROVINCE])->id,
            'organization_unit_id' => $provinceA->id,
        ]);
        $city = City::factory()->create(['province_id' => $provinceA->province_id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/organization-units', [
                'data' => [
                    'type' => 'organization-units',
                    'attributes' => [
                        'unit_type' => 'city',
                        'name' => 'Kota di Provinsi A',
                        'parent_id' => $provinceA->id,
                        'city_id' => $city->id,
                    ],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);
    }

    public function test_list_returns_empty_for_user_without_any_access_scope(): void
    {
        $this->createCountryUnit();

        $user = User::factory()->create();
        Permission::firstOrCreate(['name' => 'organization.view', 'guard_name' => 'web']);
        $user->givePermissionTo('organization.view');
        // Sengaja TIDAK diberi user_accesses apapun.

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/organization-units', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 0);
    }

    private function createCountryUnit(): OrganizationUnit
    {
        $country = Country::factory()->create();

        return app(OrganizationUnitService::class)->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'country_id' => $country->id,
        ]);
    }

    /** PRD 18 (docs/prd/feature/18-master-data-code-auto-generate.md) BR-CODE-03: basis dari parent_id sendiri. */
    public function test_next_code_endpoint_suggests_code_based_on_parent(): void
    {
        $user = $this->userWithPermissions([
            'organization.view', 'organization.create', 'organization.update', 'organization.manage',
        ]);
        $parent = OrganizationUnit::factory()->create(['code' => '0001', 'parent_id' => null]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/organization-units/next-code?parent_id='.$parent->id, ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', '0001-0001');
    }
}
