<?php

namespace Tests\Feature\Api\V1\Hr;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Absensi dibatasi per Organization Unit viewer (audit: HR belum difilter per unit). */
class AttendanceScopeTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['attendance.view', 'attendance.create', 'attendance.manage'];

    private OrganizationUnit $unitA;

    private OrganizationUnit $unitB;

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
        $this->unitB = $regionB['unit'];
        $this->outletA = $this->outletUnit($regionA['outlets'][0]);
        $this->outletB = $this->outletUnit($regionB['outlets'][0]);
    }

    public function test_province_viewer_only_lists_attendances_in_own_units(): void
    {
        $viewer = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $inScope = AmilAttendance::factory()->create(['amil_assignment_id' => $this->assignmentAt($this->outletA)->id]);
        $outOfScope = AmilAttendance::factory()->create(['amil_assignment_id' => $this->assignmentAt($this->outletB)->id]);

        $ids = collect($this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/attendances', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->json('data'))->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->assertContains((string) $inScope->id, $ids);
        $this->assertNotContains((string) $outOfScope->id, $ids);
    }

    public function test_all_scope_viewer_lists_every_attendance(): void
    {
        $viewer = $this->userWithPermissions(self::PERMISSIONS);
        AmilAttendance::factory()->create(['amil_assignment_id' => $this->assignmentAt($this->outletA)->id]);
        AmilAttendance::factory()->create(['amil_assignment_id' => $this->assignmentAt($this->outletB)->id]);

        $this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/attendances', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_amil_without_user_access_still_sees_own_attendance(): void
    {
        $assignment = $this->assignmentAt($this->outletB);
        $amil = $assignment->organizationMember->amil;
        $amil->user->givePermissionTo('attendance.view');
        $own = AmilAttendance::factory()->create(['amil_assignment_id' => $assignment->id]);
        AmilAttendance::factory()->create(['amil_assignment_id' => $this->assignmentAt($this->outletA)->id]);

        $this->actingAs($amil->user, 'sanctum')
            ->getJson('/api/v1/attendances', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $own->id);
    }

    public function test_province_viewer_cannot_show_attendance_of_other_unit(): void
    {
        $viewer = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $outOfScope = AmilAttendance::factory()->create(['amil_assignment_id' => $this->assignmentAt($this->outletB)->id]);
        $inScope = AmilAttendance::factory()->create(['amil_assignment_id' => $this->assignmentAt($this->outletA)->id]);

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/attendances/{$outOfScope->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/attendances/{$inScope->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertOk();
    }

    public function test_manager_cannot_check_in_amil_of_other_unit(): void
    {
        $manager = $this->userWithProvinceScope($this->unitA, self::PERMISSIONS);
        $outOfScope = $this->assignmentAt($this->outletB);
        $inScope = $this->assignmentAt($this->outletA);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $outOfScope->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $inScope->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertOk();
    }

    private function assignmentAt(OrganizationUnit $unit): AmilAssignment
    {
        $member = OrganizationMember::factory()->create(['amil_id' => Amil::factory()->create()->id]);

        return AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'organization_unit_id' => $unit->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);
    }

    private function outletUnit(Outlet $outlet): OrganizationUnit
    {
        return OrganizationUnit::query()
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->where('outlet_id', $outlet->id)
            ->firstOrFail();
    }
}
