<?php

namespace Tests\Feature\Api\V1\Access;

use App\Models\AccessLevel\AccessLevel;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Pengelolaan Access dibatasi per Organization Unit viewer (audit: Access belum difilter per unit). */
class UserAccessScopeTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'user-access.view', 'user-access.create', 'user-access.update', 'user-access.manage',
    ];

    private OrganizationUnit $unitA;

    private OrganizationUnit $outletA;

    private OrganizationUnit $outletB;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->seed(RolesAndPermissionsSeeder::class);

        $regionA = $this->createProvinceWithOutlets(1);
        $regionB = $this->createProvinceWithOutlets(1);

        $this->unitA = $regionA['unit'];
        $this->outletA = $this->outletUnit($regionA['outlets'][0]);
        $this->outletB = $this->outletUnit($regionB['outlets'][0]);

        $this->admin = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
    }

    public function test_lookup_lists_users_in_scope_and_users_without_scope_only(): void
    {
        $inScope = $this->userWithAccessAt($this->outletA);
        $outOfScope = $this->userWithAccessAt($this->outletB);
        $fresh = User::factory()->create();

        $ids = collect($this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/users/lookup', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->json('data'))->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->assertContains((string) $inScope->id, $ids);
        $this->assertContains((string) $fresh->id, $ids);
        $this->assertNotContains((string) $outOfScope->id, $ids);
    }

    public function test_cannot_view_access_of_user_in_other_unit(): void
    {
        $outOfScope = $this->userWithAccessAt($this->outletB);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/users/{$outOfScope->id}/access", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_cannot_assign_or_revoke_role_of_user_in_other_unit(): void
    {
        $outOfScope = $this->userWithAccessAt($this->outletB);
        Role::create(['name' => 'editor', 'guard_name' => 'web']);
        $outOfScope->assignRole('editor');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/users/{$outOfScope->id}/roles", [
                'data' => ['type' => 'user-roles', 'attributes' => ['role' => 'editor']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/users/{$outOfScope->id}/roles/editor", [], ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->assertTrue($outOfScope->fresh()->hasRole('editor'));
    }

    public function test_cannot_add_access_to_user_in_other_unit(): void
    {
        $outOfScope = $this->userWithAccessAt($this->outletB);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/users/{$outOfScope->id}/user-accesses", $this->localAccessPayload($this->outletA), ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_can_give_first_access_in_own_unit_to_user_without_scope(): void
    {
        $fresh = User::factory()->create();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/users/{$fresh->id}/user-accesses", $this->localAccessPayload($this->outletA), ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertCreated();

        $this->assertDatabaseHas('user_accesses', ['user_id' => $fresh->id, 'organization_unit_id' => $this->outletA->id]);
    }

    public function test_cannot_update_or_revoke_access_row_in_other_unit(): void
    {
        $target = $this->userWithAccessAt($this->outletA);
        $rowInOtherUnit = UserAccess::factory()->create([
            'user_id' => $target->id,
            'access_level_id' => $this->localLevel()->id,
            'organization_unit_id' => $this->outletB->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/user-accesses/{$rowInOtherUnit->id}", [
                'data' => ['type' => 'user-accesses', 'attributes' => ['is_active' => false]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/user-accesses/{$rowInOtherUnit->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->assertDatabaseHas('user_accesses', ['id' => $rowInOtherUnit->id, 'is_active' => true]);
    }

    public function test_can_revoke_access_row_in_own_unit(): void
    {
        $target = $this->userWithAccessAt($this->outletA);
        $row = $target->userAccesses()->firstOrFail();

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/user-accesses/{$row->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertNoContent();
    }

    /** @return array<string, mixed> */
    private function localAccessPayload(OrganizationUnit $unit): array
    {
        return ['data' => ['type' => 'user-accesses', 'attributes' => [
            'access_level_id' => $this->localLevel()->id,
            'organization_unit_id' => $unit->id,
        ]]];
    }

    private function localLevel(): AccessLevel
    {
        return AccessLevel::query()->firstOrCreate(['code' => AccessLevel::LOCAL], ['name' => AccessLevel::LOCAL]);
    }

    private function userWithAccessAt(OrganizationUnit $unit): User
    {
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->localLevel()->id,
            'organization_unit_id' => $unit->id,
            'is_active' => true,
        ]);

        return $user;
    }

    private function outletUnit(Outlet $outlet): OrganizationUnit
    {
        return OrganizationUnit::query()
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->where('outlet_id', $outlet->id)
            ->firstOrFail();
    }
}
