<?php

namespace Tests\Feature\Api\V1\Hr;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Cuti dibatasi per Organization Unit viewer (audit: HR belum difilter per unit). */
class LeaveRequestScopeTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['leave.view', 'leave.create', 'leave.manage'];

    private OrganizationUnit $unitA;

    private OrganizationUnit $outletA;

    private OrganizationUnit $outletB;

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
    }

    public function test_province_viewer_only_lists_leave_requests_of_amil_in_own_units(): void
    {
        $viewer = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $inScope = LeaveRequest::factory()->create(['amil_id' => $this->amilAt($this->outletA)->id]);
        $outOfScope = LeaveRequest::factory()->create(['amil_id' => $this->amilAt($this->outletB)->id]);

        $ids = collect($this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/leave-requests', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->json('data'))->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->assertContains((string) $inScope->id, $ids);
        $this->assertNotContains((string) $outOfScope->id, $ids);
    }

    public function test_amil_without_user_access_still_sees_own_leave_requests(): void
    {
        $amil = $this->amilAt($this->outletB);
        $amil->user->givePermissionTo('leave.view');
        $own = LeaveRequest::factory()->create(['amil_id' => $amil->id]);
        LeaveRequest::factory()->create(['amil_id' => $this->amilAt($this->outletA)->id]);

        $this->actingAs($amil->user, 'sanctum')
            ->getJson('/api/v1/leave-requests', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $own->id);
    }

    public function test_province_viewer_cannot_show_leave_request_of_other_unit(): void
    {
        $viewer = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $outOfScope = LeaveRequest::factory()->create(['amil_id' => $this->amilAt($this->outletB)->id]);

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/leave-requests/{$outOfScope->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_cannot_submit_leave_for_amil_of_other_unit(): void
    {
        $viewer = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $outOfScope = $this->amilAt($this->outletB);

        $this->actingAs($viewer, 'sanctum')
            ->postJson("/api/v1/amils/{$outOfScope->id}/leave-requests", [
                'data' => [
                    'type' => 'leave-requests',
                    'attributes' => [
                        'leave_type_id' => LeaveType::factory()->create()->id,
                        'start_date' => now()->toDateString(),
                        'end_date' => now()->addDay()->toDateString(),
                        'reason' => 'Keperluan keluarga',
                    ],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_cannot_delete_leave_request_of_other_unit(): void
    {
        $viewer = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $outOfScope = LeaveRequest::factory()->create(['amil_id' => $this->amilAt($this->outletB)->id]);

        $this->actingAs($viewer, 'sanctum')
            ->deleteJson("/api/v1/leave-requests/{$outOfScope->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->assertDatabaseHas('leave_requests', ['id' => $outOfScope->id]);
    }

    public function test_leave_manager_cannot_approve_leave_request_of_other_unit(): void
    {
        $manager = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $outOfScope = LeaveRequest::factory()->create(['amil_id' => $this->amilAt($this->outletB)->id]);
        $inScope = LeaveRequest::factory()->create(['amil_id' => $this->amilAt($this->outletA)->id]);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/v1/leave-requests/{$outOfScope->id}/approve", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/v1/leave-requests/{$inScope->id}/approve", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('data.attributes.status', LeaveRequest::STATUS_APPROVED);
    }

    private function amilAt(OrganizationUnit $unit): Amil
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => true,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);

        return $amil;
    }

    private function outletUnit(Outlet $outlet): OrganizationUnit
    {
        return OrganizationUnit::query()
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->where('outlet_id', $outlet->id)
            ->firstOrFail();
    }
}
