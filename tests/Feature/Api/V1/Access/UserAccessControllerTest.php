<?php

namespace Tests\Feature\Api\V1\Access;

use App\Models\AccessLevel\AccessLevel;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class UserAccessControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'user-access.view', 'user-access.create', 'user-access.update', 'user-access.manage',
    ];

    public function test_guest_cannot_lookup_users(): void
    {
        $this->getJson('/api/v1/users/lookup', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_lookup_users(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'user-access.view', 'guard_name' => 'web']);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/users/lookup', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_lookup_users_finds_by_name_or_email(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users/lookup?filter[search]=budi', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);
        $this->assertTrue(collect($response->json('data'))->contains(fn ($row) => $row['id'] === (string) $target->id));
    }

    public function test_assign_role_to_user(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/roles", [
                'data' => ['type' => 'user-roles', 'attributes' => ['role' => 'editor']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);
        $this->assertTrue($target->fresh()->hasRole('editor'));
    }

    public function test_revoke_role_from_user(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        Role::create(['name' => 'editor', 'guard_name' => 'web']);
        $target->assignRole('editor');

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/users/{$target->id}/roles/editor", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204);
        $this->assertFalse($target->fresh()->hasRole('editor'));
    }

    public function test_create_access_all_level_rejects_organization_unit(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $allLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => 'All']);
        $country = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'parent_id' => null]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                'data' => ['type' => 'user-accesses', 'attributes' => [
                    'access_level_id' => $allLevel->id,
                    'organization_unit_id' => $country->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_create_access_country_level_rejects_city_unit(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $countryLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::COUNTRY], ['name' => 'Country']);
        $country = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'parent_id' => null]);
        $province = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE, 'parent_id' => $country->id]);
        $city = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_CITY, 'parent_id' => $province->id]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                'data' => ['type' => 'user-accesses', 'attributes' => [
                    'access_level_id' => $countryLevel->id,
                    'organization_unit_id' => $city->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_create_access_country_level_with_country_unit_succeeds(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $countryLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::COUNTRY], ['name' => 'Country']);
        $country = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'parent_id' => null]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                'data' => ['type' => 'user-accesses', 'attributes' => [
                    'access_level_id' => $countryLevel->id,
                    'organization_unit_id' => $country->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.attributes.access_level_code', 'COUNTRY');

        $this->assertDatabaseHas('user_accesses', ['user_id' => $target->id, 'organization_unit_id' => $country->id]);
    }

    public function test_create_access_local_level_accepts_city_and_outlet(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $localLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::LOCAL], ['name' => 'Local']);
        $country = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'parent_id' => null]);
        $province = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE, 'parent_id' => $country->id]);
        $city = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_CITY, 'parent_id' => $province->id]);
        $outlet = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_OUTLET, 'parent_id' => $city->id]);

        foreach ([$city, $outlet] as $unit) {
            $response = $this->actingAs($admin, 'sanctum')
                ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                    'data' => ['type' => 'user-accesses', 'attributes' => [
                        'access_level_id' => $localLevel->id,
                        'organization_unit_id' => $unit->id,
                    ]],
                ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

            $response->assertStatus(201);
        }
    }

    public function test_create_access_local_level_rejects_province_unit(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $localLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::LOCAL], ['name' => 'Local']);
        $country = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'parent_id' => null]);
        $province = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE, 'parent_id' => $country->id]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                'data' => ['type' => 'user-accesses', 'attributes' => [
                    'access_level_id' => $localLevel->id,
                    'organization_unit_id' => $province->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_update_access_can_deactivate(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $allLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => 'All']);
        $userAccess = UserAccess::factory()->create([
            'user_id' => $target->id,
            'access_level_id' => $allLevel->id,
            'organization_unit_id' => null,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/user-accesses/{$userAccess->id}", [
                'data' => ['type' => 'user-accesses', 'attributes' => ['is_active' => false]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);
    }

    /** Privilege-escalation guard (2026-12-02): grantor scope PROVINCE tidak boleh grant ALL. */
    public function test_grantor_without_all_scope_cannot_grant_all_level(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'user-access.create', 'guard_name' => 'web']);
        $provinceLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::PROVINCE], ['name' => 'Province']);
        $allLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => 'All']);
        $country = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'parent_id' => null]);
        $province = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE, 'parent_id' => $country->id]);

        $grantor = User::factory()->create();
        $grantor->givePermissionTo('user-access.create');
        UserAccess::factory()->create([
            'user_id' => $grantor->id,
            'access_level_id' => $provinceLevel->id,
            'organization_unit_id' => $province->id,
        ]);
        $target = User::factory()->create();

        $response = $this->actingAs($grantor, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                'data' => ['type' => 'user-accesses', 'attributes' => ['access_level_id' => $allLevel->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    /** Privilege-escalation guard: grantor scope PROVINCE A tidak boleh grant unit di PROVINCE B. */
    public function test_grantor_cannot_grant_scope_outside_own_accessible_units(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'user-access.create', 'guard_name' => 'web']);
        $provinceLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::PROVINCE], ['name' => 'Province']);
        $country = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'parent_id' => null]);
        $provinceA = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE, 'parent_id' => $country->id]);
        $provinceB = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_PROVINCE, 'parent_id' => $country->id]);

        $grantor = User::factory()->create();
        $grantor->givePermissionTo('user-access.create');
        UserAccess::factory()->create([
            'user_id' => $grantor->id,
            'access_level_id' => $provinceLevel->id,
            'organization_unit_id' => $provinceA->id,
        ]);
        $target = User::factory()->create();

        $response = $this->actingAs($grantor, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                'data' => ['type' => 'user-accesses', 'attributes' => [
                    'access_level_id' => $provinceLevel->id,
                    'organization_unit_id' => $provinceB->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    /** Regresi: grantor dengan scope ALL tetap boleh grant apapun (termasuk ALL) ke user lain. */
    public function test_grantor_with_all_scope_can_grant_all_level(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $allLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => 'All']);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/user-accesses", [
                'data' => ['type' => 'user-accesses', 'attributes' => ['access_level_id' => $allLevel->id]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);
    }

    public function test_delete_access_removes_scope(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();
        $allLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => 'All']);
        $userAccess = UserAccess::factory()->create([
            'user_id' => $target->id,
            'access_level_id' => $allLevel->id,
            'organization_unit_id' => null,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/user-accesses/{$userAccess->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('user_accesses', ['id' => $userAccess->id]);
    }
}
