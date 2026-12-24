<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\AccessLevel\AccessLevel;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Position\Position;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Scope cascade Organization Unit untuk Amil
 * (docs/prd/feature/19-scope-cascade-filtering-amil-user-backlog.md BR-SCP-01/03/05).
 */
class AmilScopeTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'amil.view', 'amil.update', 'amil.manage',
        'assignment.view', 'assignment.create', 'assignment.manage',
        'employment.view', 'membership.create',
    ];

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

    public function test_province_viewer_sees_amil_assigned_to_descendant_outlet_only(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $inScope = $this->amilAssignedTo($this->outletUnit($this->regionA['outlets'][1]));
        $outOfScope = $this->amilAssignedTo($this->outletUnit($this->regionB['outlets'][0]));

        $ids = $this->listAmilIds($viewer);

        $this->assertContains((string) $inScope->id, $ids);
        $this->assertNotContains((string) $outOfScope->id, $ids);
    }

    public function test_amil_with_one_active_assignment_in_scope_is_listed(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionB['outlets'][0]));
        $this->addAssignment($amil, $this->outletUnit($this->regionA['outlets'][0]));

        $this->assertContains((string) $amil->id, $this->listAmilIds($viewer));
    }

    public function test_amil_with_only_ended_assignment_in_scope_is_not_listed(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionA['outlets'][0]), AmilAssignment::STATUS_ENDED);

        $this->assertNotContains((string) $amil->id, $this->listAmilIds($viewer));
    }

    public function test_amil_without_assignment_is_listed_when_its_user_access_is_in_scope(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $this->grantAccess($amil->user, $this->outletUnit($this->regionA['outlets'][0]));

        $this->assertContains((string) $amil->id, $this->listAmilIds($viewer));
    }

    public function test_viewer_with_all_scope_sees_every_amil(): void
    {
        $viewer = $this->userWithPermissions(self::PERMISSIONS);
        $assigned = $this->amilAssignedTo($this->outletUnit($this->regionB['outlets'][0]));
        $unassigned = Amil::factory()->create();

        $ids = $this->listAmilIds($viewer);

        $this->assertContains((string) $assigned->id, $ids);
        $this->assertContains((string) $unassigned->id, $ids);
    }

    public function test_viewer_without_any_access_sees_no_amil(): void
    {
        $viewer = $this->userWithPermissions(self::PERMISSIONS);
        $viewer->userAccesses()->delete();
        $this->amilAssignedTo($this->outletUnit($this->regionA['outlets'][0]));

        $this->assertSame([], $this->listAmilIds($viewer));
    }

    public function test_show_and_update_amil_outside_scope_is_forbidden(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionB['outlets'][0]));

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($viewer, 'sanctum')
            ->patchJson("/api/v1/amils/{$amil->id}", [
                'data' => ['type' => 'amils', 'id' => (string) $amil->id, 'attributes' => ['full_name' => 'X']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_show_amil_in_scope_is_allowed(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionA['outlets'][0]));

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('data.id', (string) $amil->id);
    }

    public function test_nested_resources_of_amil_outside_scope_are_forbidden(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionB['outlets'][0]));

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}/assignments", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}/employments", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($viewer, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}/avatar", [], ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_cannot_create_assignment_to_unit_outside_scope(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionA['outlets'][0]));

        $this->actingAs($viewer, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments", [
                'data' => ['type' => 'amil-assignments', 'attributes' => [
                    'organization_unit_id' => $this->outletUnit($this->regionB['outlets'][0])->id,
                    'position_id' => Position::factory()->create()->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_cannot_end_assignment_located_outside_scope(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionA['outlets'][0]));
        $foreignAssignment = $this->addAssignment($amil, $this->outletUnit($this->regionB['outlets'][0]));

        $this->actingAs($viewer, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/assignments/{$foreignAssignment->id}/end", [
                'data' => ['type' => 'amil-assignments', 'attributes' => ['reason' => 'Selesai']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_listing_follows_viewer_access_change_despite_cache(): void
    {
        $viewer = $this->userWithProvinceScope($this->regionA['unit'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($this->outletUnit($this->regionB['outlets'][0]));

        $this->assertNotContains((string) $amil->id, $this->listAmilIds($viewer));

        $this->grantAccess($viewer, $this->regionB['unit'], AccessLevel::PROVINCE);

        $this->assertContains((string) $amil->id, $this->listAmilIds($viewer));
    }

    /** @return list<string> */
    private function listAmilIds(User $viewer): array
    {
        $response = $this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/amils?page[size]=100', ['Accept' => self::MEDIA_TYPE])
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

    private function amilAssignedTo(OrganizationUnit $unit, string $status = AmilAssignment::STATUS_ACTIVE): Amil
    {
        $amil = Amil::factory()->create();
        OrganizationMember::factory()->create(['amil_id' => $amil->id, 'status' => 'active']);
        $amil = $amil->fresh();

        $this->addAssignment($amil, $unit, $status);

        return $amil;
    }

    private function addAssignment(Amil $amil, OrganizationUnit $unit, string $status = AmilAssignment::STATUS_ACTIVE): AmilAssignment
    {
        return AmilAssignment::factory()->create([
            'organization_member_id' => $amil->membership->id,
            'organization_unit_id' => $unit->id,
            'status' => $status,
        ]);
    }

    private function grantAccess(User $user, OrganizationUnit $unit, string $levelCode = AccessLevel::LOCAL): void
    {
        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => $levelCode], ['name' => $levelCode])->id,
            'organization_unit_id' => $unit->id,
            'is_active' => true,
        ]);
    }
}
