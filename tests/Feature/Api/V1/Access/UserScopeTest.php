<?php

namespace Tests\Feature\Api\V1\Access;

use App\Models\AccessLevel\AccessLevel;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Scope cascade Organization Unit untuk listing & Policy User
 * (docs/prd/feature/19-scope-cascade-filtering-amil-user-backlog.md BR-SCP-02/03/05).
 */
class UserScopeTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['user.view', 'user.update', 'user.manage'];

    /** @var array{province: Province, unit: OrganizationUnit, outlets: array<int, Outlet>} */
    private array $regionA;

    /** @var array{province: Province, unit: OrganizationUnit, outlets: array<int, Outlet>} */
    private array $regionB;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->regionA = $this->createProvinceWithOutlets();
        $this->regionB = $this->createProvinceWithOutlets(1);
    }

    public function test_province_viewer_sees_users_with_access_in_descendant_units_only(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $inScope = $this->userWithAccessAt($this->outletUnit($this->regionA['outlets'][1]));
        $outOfScope = $this->userWithAccessAt($this->outletUnit($this->regionB['outlets'][0]));

        $ids = $this->listUserIds($viewer);

        $this->assertContains((string) $inScope->id, $ids);
        $this->assertContains((string) $viewer->id, $ids);
        $this->assertNotContains((string) $outOfScope->id, $ids);
    }

    public function test_user_without_any_user_access_is_only_visible_to_all_scope(): void
    {
        $orphan = User::factory()->create();
        $provinceViewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $allViewer = $this->userWithPermissions(self::PERMISSIONS);

        $this->assertNotContains((string) $orphan->id, $this->listUserIds($provinceViewer));
        $this->assertContains((string) $orphan->id, $this->listUserIds($allViewer));
    }

    public function test_inactive_or_expired_user_access_does_not_bring_user_into_scope(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $inactive = $this->userWithAccessAt($this->outletUnit($this->regionA['outlets'][0]), ['is_active' => false]);
        $expired = $this->userWithAccessAt($this->outletUnit($this->regionA['outlets'][0]), ['ends_at' => now()->subDay()]);

        $ids = $this->listUserIds($viewer);

        $this->assertNotContains((string) $inactive->id, $ids);
        $this->assertNotContains((string) $expired->id, $ids);
    }

    public function test_all_scope_target_is_hidden_from_non_all_viewer(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $superAdmin = $this->userWithPermissions(self::PERMISSIONS);

        $this->assertNotContains((string) $superAdmin->id, $this->listUserIds($viewer));
    }

    public function test_amil_user_is_visible_through_active_assignment_in_scope(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => 'active']);
        AmilAssignment::factory()->create([
            'organization_member_id' => $membership->id,
            'organization_unit_id' => $this->outletUnit($this->regionA['outlets'][0])->id,
        ]);

        $this->assertContains((string) $amil->user_id, $this->listUserIds($viewer));
    }

    public function test_show_update_delete_user_outside_scope_is_forbidden(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $target = $this->userWithAccessAt($this->outletUnit($this->regionB['outlets'][0]));

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/users/{$target->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($viewer, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}", [
                'data' => ['type' => 'users', 'id' => (string) $target->id, 'attributes' => ['name' => 'X']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($viewer, 'sanctum')
            ->deleteJson("/api/v1/users/{$target->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_show_user_in_scope_is_allowed(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $target = $this->userWithAccessAt($this->outletUnit($this->regionA['outlets'][0]));

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/users/{$target->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('data.id', (string) $target->id);
    }

    public function test_listing_follows_target_access_revocation_despite_cache(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $target = $this->userWithAccessAt($this->outletUnit($this->regionA['outlets'][0]));

        $this->assertContains((string) $target->id, $this->listUserIds($viewer));

        $viewer->userAccesses()->first()->update(['is_active' => false]);

        $this->assertNotContains((string) $target->id, $this->listUserIds($viewer));
    }

    /** @return list<string> */
    private function listUserIds(User $viewer): array
    {
        $response = $this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/users?page[size]=100', ['Accept' => self::MEDIA_TYPE])
            ->assertOk();

        return collect($response->json('data'))->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    private function outletUnit(Outlet $outlet): OrganizationUnit
    {
        return OrganizationUnit::query()
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->where('outlet_id', $outlet->id)
            ->firstOrFail();
    }

    /** @param array<string, mixed> $overrides */
    private function userWithAccessAt(OrganizationUnit $unit, array $overrides = []): User
    {
        $user = User::factory()->create();

        UserAccess::factory()->create(array_merge([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => AccessLevel::LOCAL], ['name' => AccessLevel::LOCAL])->id,
            'organization_unit_id' => $unit->id,
            'is_active' => true,
        ], $overrides));

        return $user;
    }
}
