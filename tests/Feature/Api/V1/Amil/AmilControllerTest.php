<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Http\Services\MembershipService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_guest_cannot_list_amils(): void
    {
        $this->getJson('/api/v1/amils', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $targetUser = User::factory()->create();

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'user_id' => $targetUser->id,
                    'code' => 'AMIL-0001',
                    'full_name' => 'Budi Santoso',
                    'whatsapp_number' => '081234567890',
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.attributes.code', 'AMIL-0001')
            ->assertJsonPath('data.attributes.full_name', 'Budi Santoso')
            ->assertJsonPath('data.attributes.whatsapp_number', '6281234567890');

        $this->assertDatabaseHas('amils', ['user_id' => $targetUser->id, 'code' => 'AMIL-0001']);

        $this->recordApiExample('v1', 'Amils', 'Create Amil', 'POST', '/api/v1/amils', $response, $payload);
    }

    /** AC-AMIL-03/BR-AMIL-04: amil+membership satu transaction — gagal membership = amil ikut rollback, bukan tersimpan separuh. */
    public function test_amil_creation_rolls_back_when_membership_creation_fails(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $targetUser = User::factory()->create();

        $this->mock(MembershipService::class, function ($mock) {
            $mock->shouldReceive('create')->once()->andThrow(new \RuntimeException('simulated membership failure'));
        });

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'user_id' => $targetUser->id,
                    'code' => 'AMIL-ROLLBACK',
                    'full_name' => 'Gagal Atomic',
                    'create_membership' => true,
                ],
            ],
        ];

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(500);

        $this->assertDatabaseMissing('amils', ['code' => 'AMIL-ROLLBACK']);
    }

    /** BR-AMIL-01/03: satu user maksimal satu amils. */
    public function test_user_cannot_have_two_amil_profiles(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $targetUser = User::factory()->create();
        Amil::factory()->create(['user_id' => $targetUser->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', [
                'data' => [
                    'type' => 'amils',
                    'attributes' => ['user_id' => $targetUser->id, 'code' => 'AMIL-0002', 'full_name' => 'Budi Lain'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/user_id');
    }

    public function test_authenticated_user_can_list_amils(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Amil::factory()->create(['full_name' => 'Budi Santoso']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/amils', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.membership', null);

        $this->recordApiExample('v1', 'Amils', 'List Amils', 'GET', '/api/v1/amils', $response);
    }

    /** Listing menyertakan status membership (dipakai badge Aktif/Tidak Aktif di halaman daftar Amil). */
    public function test_amil_list_includes_active_membership_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        OrganizationMember::create([
            'amil_id' => $amil->id,
            'status' => OrganizationMember::STATUS_ACTIVE,
            'starts_at' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/amils', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.attributes.membership.status', OrganizationMember::STATUS_ACTIVE);
    }

    /** Default listing (tanpa filter) tampil semua data, diurutkan dari yang terakhir diupdate. */
    public function test_amil_list_defaults_to_most_recently_updated_first(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $older = Amil::factory()->create(['full_name' => 'Amil Lama']);
        $older->forceFill(['updated_at' => now()->subDays(2)])->save();

        $newer = Amil::factory()->create(['full_name' => 'Amil Baru']);
        $newer->forceFill(['updated_at' => now()->subHour()])->save();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/amils', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', (string) $newer->id)
            ->assertJsonPath('data.1.id', (string) $older->id);
    }

    public function test_authenticated_user_can_show_amil_with_nested_relations(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $amil->id)
            ->assertJsonPath('data.attributes.addresses', [])
            ->assertJsonPath('data.attributes.family_members', [])
            ->assertJsonPath('data.attributes.user.id', $amil->user_id)
            ->assertJsonPath('data.attributes.user.email', $amil->user->email)
            ->assertJsonPath('data.attributes.user.roles', [])
            ->assertJsonPath('data.attributes.user.access_scope_codes', []);

        $this->recordApiExample('v1', 'Amils', 'Show Amil', 'GET', '/api/v1/amils/{id}', $response);
    }

    /**
     * BR-AMIL (tampilan "Jabatan"): kalau Amil punya lebih dari satu assignment aktif,
     * urutan assignments di response HARUS dari level Organization Unit paling tinggi
     * (dekat root, depth kecil) ke paling rendah — bukan urutan insert ke DB.
     */
    public function test_show_orders_assignments_by_organization_unit_level_from_highest_to_lowest(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $lowLevelUnit = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_OUTLET]);
        OrganizationUnitClosure::factory()->create([
            'ancestor_id' => $lowLevelUnit->id, 'descendant_id' => $lowLevelUnit->id, 'depth' => 0,
        ]);
        OrganizationUnitClosure::factory()->create([
            'ancestor_id' => OrganizationUnit::factory()->create()->id, 'descendant_id' => $lowLevelUnit->id, 'depth' => 2,
        ]);

        $highLevelUnit = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY]);
        OrganizationUnitClosure::factory()->create([
            'ancestor_id' => $highLevelUnit->id, 'descendant_id' => $highLevelUnit->id, 'depth' => 0,
        ]);

        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        // Insert assignment unit level RENDAH lebih dulu, supaya tes membuktikan urutan
        // response ditentukan oleh depth, bukan urutan baris dibuat.
        $lowAssignment = AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'organization_unit_id' => $lowLevelUnit->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
            'is_primary' => false,
        ]);
        $highAssignment = AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'organization_unit_id' => $highLevelUnit->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
            'is_primary' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.assignments.0.id', $highAssignment->id)
            ->assertJsonPath('data.attributes.assignments.1.id', $lowAssignment->id);
    }

    public function test_authenticated_user_can_update_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create(['full_name' => 'Budi Santoso']);

        $payload = [
            'data' => ['type' => 'amils', 'attributes' => ['full_name' => 'Budi Santoso Updated']],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/amils/{$amil->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.full_name', 'Budi Santoso Updated');

        $this->recordApiExample('v1', 'Amils', 'Update Amil', 'PATCH', '/api/v1/amils/{id}', $response, $payload);
    }

    public function test_no_destroy_route_is_registered_for_amils(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);
    }

    /** BR filter lokasi (sidebar "Data > Amil"): outlet/city/province/country difilter lewat assignment aktif. */
    public function test_amil_list_can_be_filtered_by_outlet_and_its_ancestor_geography(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        $organizationUnit = OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'country_id' => null,
            'province_id' => null,
            'city_id' => null,
            'outlet_id' => $outlet->id,
        ]);

        $amilInOutlet = Amil::factory()->create(['full_name' => 'Amil Dalam Outlet']);
        $member = OrganizationMember::factory()->create(['amil_id' => $amilInOutlet->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'organization_unit_id' => $organizationUnit->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);

        Amil::factory()->create(['full_name' => 'Amil Tanpa Assignment']);

        foreach (
            [
                'outlet_id' => $outlet->id,
                'city_id' => $city->id,
                'province_id' => $province->id,
                'country_id' => $country->id,
            ] as $filterKey => $filterValue
        ) {
            $response = $this->actingAs($user, 'sanctum')
                ->getJson("/api/v1/amils?filter[{$filterKey}]={$filterValue}", ['Accept' => self::MEDIA_TYPE]);

            $response->assertStatus(200)
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.id', (string) $amilInOutlet->id);
        }
    }

    public function test_amil_list_filtered_by_outlet_excludes_ended_assignment(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $outlet = Outlet::factory()->create();
        $organizationUnit = OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'country_id' => null,
            'province_id' => null,
            'city_id' => null,
            'outlet_id' => $outlet->id,
        ]);

        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'organization_unit_id' => $organizationUnit->id,
            'status' => AmilAssignment::STATUS_ENDED,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils?filter[outlet_id]={$outlet->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }

    /** Halaman amil.create: buat Amil + akun User baru sekaligus (atomic), lihat AmilService::create(). */
    public function test_authenticated_user_can_create_amil_with_new_user_account(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'amil-biasa', 'guard_name' => 'web']);

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'code' => 'AMIL-NEWUSER',
                    'full_name' => 'Amil Baru',
                    'user' => [
                        'name' => 'Amil Baru',
                        'email' => 'amil.baru@example.test',
                        'password' => 'password123',
                    ],
                    'role' => $role->name,
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.code', 'AMIL-NEWUSER');

        $this->assertDatabaseHas('users', ['email' => 'amil.baru@example.test', 'name' => 'Amil Baru']);
        $newUserId = User::where('email', 'amil.baru@example.test')->value('id');
        $this->assertDatabaseHas('amils', ['code' => 'AMIL-NEWUSER', 'user_id' => $newUserId]);
    }

    /** Role & scope access (opsional di form amil.create) ikut dibuat dalam transaction yang sama. */
    public function test_create_amil_with_new_user_can_assign_role_and_scope(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'amil-biasa', 'guard_name' => 'web']);
        $accessLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => AccessLevel::ALL]);

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'code' => 'AMIL-ROLESCOPE',
                    'full_name' => 'Amil Role Scope',
                    'user' => [
                        'name' => 'Amil Role Scope',
                        'email' => 'amil.rolescope@example.test',
                        'password' => 'password123',
                    ],
                    'role' => $role->name,
                    'access_level_id' => $accessLevel->id,
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);

        $newUserId = User::where('email', 'amil.rolescope@example.test')->value('id');
        $this->assertDatabaseHas('model_has_roles', ['model_id' => $newUserId, 'role_id' => $role->id]);
        $this->assertDatabaseHas('user_accesses', ['user_id' => $newUserId, 'access_level_id' => $accessLevel->id]);
    }

    /** BR-AMIL-ROLE-01 (docs/prd/feature/17-amil-role-scope-access-create.md): role wajib saat buat User baru sekaligus. */
    public function test_create_amil_with_new_user_requires_role(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'code' => 'AMIL-NOROLE',
                    'full_name' => 'Amil Tanpa Role',
                    'user' => [
                        'name' => 'Amil Tanpa Role',
                        'email' => 'amil.norole@example.test',
                        'password' => 'password123',
                    ],
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/role');

        $this->assertDatabaseMissing('users', ['email' => 'amil.norole@example.test']);
    }

    /** BR-AMIL-ROLE-02: super-admin tidak boleh di-assign lewat jalur create Amil, walau dikirim langsung ke API. */
    public function test_create_amil_with_new_user_cannot_assign_super_admin_role(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'code' => 'AMIL-SUPERADMIN',
                    'full_name' => 'Amil Super Admin',
                    'user' => [
                        'name' => 'Amil Super Admin',
                        'email' => 'amil.superadmin@example.test',
                        'password' => 'password123',
                    ],
                    'role' => 'super-admin',
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/role');

        $this->assertDatabaseMissing('users', ['email' => 'amil.superadmin@example.test']);
    }

    /** Jalur user_id (link ke User existing) TIDAK terdampak — role tetap opsional di sana. */
    public function test_create_amil_with_existing_user_id_does_not_require_role(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $existingUser = User::factory()->create();

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'code' => 'AMIL-EXISTINGUSER',
                    'full_name' => 'Amil User Existing',
                    'user_id' => $existingUser->id,
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201);
    }

    /**
     * BR-AMIL-04/BR-MEM-07 diperluas: User baru yang dibuat bersamaan Amil juga HARUS
     * ikut rollback kalau langkah lain di transaction gagal — tidak boleh ada User
     * "yatim" tanpa profil Amil.
     */
    public function test_amil_creation_with_new_user_rolls_back_user_when_membership_creation_fails(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'amil-biasa', 'guard_name' => 'web']);

        $this->mock(MembershipService::class, function ($mock) {
            $mock->shouldReceive('create')->once()->andThrow(new \RuntimeException('simulated membership failure'));
        });

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'code' => 'AMIL-NEWUSER-ROLLBACK',
                    'full_name' => 'Gagal Atomic Baru',
                    'create_membership' => true,
                    'user' => [
                        'name' => 'Gagal Atomic Baru',
                        'email' => 'amil.rollback@example.test',
                        'password' => 'password123',
                    ],
                    'role' => $role->name,
                ],
            ],
        ];

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(500);

        $this->assertDatabaseMissing('amils', ['code' => 'AMIL-NEWUSER-ROLLBACK']);
        $this->assertDatabaseMissing('users', ['email' => 'amil.rollback@example.test']);
    }

    /** StoreAmilRequest: user_id dan user (nested) saling eksklusif — salah satu wajib diisi. */
    public function test_create_amil_without_user_id_or_user_payload_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', [
                'data' => ['type' => 'amils', 'attributes' => ['code' => 'AMIL-NOUSER', 'full_name' => 'Tanpa User']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_user_without_permission_cannot_create_amil(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', [
                'data' => ['type' => 'amils', 'attributes' => ['user_id' => $targetUser->id, 'code' => 'AMIL-0001', 'full_name' => 'Budi']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    /** PRD 18 (docs/prd/feature/18-master-data-code-auto-generate.md) BR-CODE-06: tombol Generate manual, prefix AMIL-. */
    public function test_next_code_endpoint_returns_amil_prefixed_sequential_code(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Amil::factory()->create(['code' => 'AMIL-0001']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/amils/next-code', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', 'AMIL-0002');
    }

    /** §25 D-03 / ADR 0001: akun baru untuk Amil tidak boleh memakai email Akun Terhapus. */
    public function test_create_amil_with_new_user_rejects_email_of_soft_deleted_user(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $role = Role::create(['name' => 'amil-biasa', 'guard_name' => 'web']);
        User::factory()->create(['email' => 'lama@example.test'])->delete();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/amils', [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'code' => 'AMIL-REUSE',
                    'full_name' => 'Amil Pengganti',
                    'user' => ['name' => 'Amil Pengganti', 'email' => 'lama@example.test', 'password' => 'password123'],
                    'role' => $role->name,
                ],
            ],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/user/email')
            ->assertJsonPath('errors.0.detail', 'Email sudah digunakan.');
        $this->assertDatabaseMissing('amils', ['code' => 'AMIL-REUSE']);
    }

    public function test_create_amil_rejects_soft_deleted_user_id(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $deletedUser = User::factory()->create();
        $deletedUser->delete();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/amils', [
            'data' => [
                'type' => 'amils',
                'attributes' => ['user_id' => $deletedUser->id, 'code' => 'AMIL-GONE', 'full_name' => 'Amil Hilang'],
            ],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/user_id');
        $this->assertDatabaseMissing('amils', ['code' => 'AMIL-GONE']);
    }
}
