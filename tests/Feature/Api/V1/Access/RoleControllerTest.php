<?php

namespace Tests\Feature\Api\V1\Access;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'role.view', 'role.create', 'role.update', 'role.manage',
    ];

    public function test_guest_cannot_list_roles(): void
    {
        $this->getJson('/api/v1/roles', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_role(): void
    {
        // Permission row harus ADA (lewat seeder) walau tidak di-assign ke user —
        // kalau tidak, hasPermissionTo() melempar PermissionDoesNotExist (500),
        // bukan 403 (msd-laravel-authorization §1).
        Permission::firstOrCreate(['name' => 'role.create', 'guard_name' => 'web']);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/roles', [
                'data' => ['type' => 'roles', 'attributes' => ['name' => 'editor']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_role(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => ['type' => 'roles', 'attributes' => ['name' => 'editor']],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/roles', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'roles')
            ->assertJsonPath('data.attributes.name', 'editor');

        $this->assertDatabaseHas('roles', ['name' => 'editor', 'guard_name' => 'web']);
    }

    public function test_duplicate_role_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/roles', [
                'data' => ['type' => 'roles', 'attributes' => ['name' => 'editor']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_authenticated_user_can_list_roles(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/roles', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);

        $this->assertGreaterThanOrEqual(1, $response->json('meta.total'));
    }

    public function test_authenticated_user_can_show_role(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/roles/{$role->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'editor');
    }

    public function test_authenticated_user_can_rename_role(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/roles/{$role->id}", [
                'data' => ['type' => 'roles', 'attributes' => ['name' => 'content-editor']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'content-editor');
    }

    public function test_super_admin_role_cannot_be_renamed(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/roles/{$role->id}", [
                'data' => ['type' => 'roles', 'attributes' => ['name' => 'renamed']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(409);
    }

    public function test_role_can_sync_permissions(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'organization.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'organization.update', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/roles/{$role->id}/permissions", [
                'data' => ['type' => 'roles', 'attributes' => ['permissions' => ['organization.view', 'organization.update']]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);

        $this->assertEqualsCanonicalizing(
            ['organization.view', 'organization.update'],
            $role->fresh()->permissions->pluck('name')->all(),
        );
    }

    public function test_role_without_users_can_be_deleted(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/roles/{$role->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204)->assertNoContent();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_role_still_assigned_to_user_cannot_be_deleted(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
        $otherUser = User::factory()->create();
        $otherUser->assignRole('editor');

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/roles/{$role->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(409);
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    /** PRD 17 (docs/prd/feature/17-amil-role-scope-access-create.md) — dipakai dropdown amil.create. */
    public function test_roles_list_can_exclude_a_role_by_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::create(['name' => 'amil-biasa', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/roles?filter[exclude_name]=super-admin', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);

        $names = collect($response->json('data'))->pluck('attributes.name');
        $this->assertTrue($names->contains('amil-biasa'));
        $this->assertFalse($names->contains('super-admin'));
    }

    public function test_super_admin_role_cannot_be_deleted(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/roles/{$role->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(409);
    }
}
