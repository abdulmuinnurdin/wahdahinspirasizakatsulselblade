<?php

namespace Tests\Feature\Api\V1\Hr;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AttendanceControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['attendance.view', 'attendance.create', 'attendance.manage'];

    /** Amil "self-service": tetap butuh permission attendance.create (permission-first, konsisten seluruh app), DITAMBAH kepemilikan assignment. */
    private function makeOwnAssignment(): array
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $amil->user->givePermissionTo('attendance.create');

        return [$amil, $assignment];
    }

    public function test_guest_cannot_list_attendances(): void
    {
        $this->getJson('/api/v1/attendances', ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_owner_can_check_in_on_own_active_assignment(): void
    {
        [$amil, $assignment] = $this->makeOwnAssignment();

        $response = $this->actingAs($amil->user, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.attributes.status', 'hadir');
        $this->assertNotNull($response->json('data.attributes.jam_masuk'));
    }

    public function test_user_cannot_check_in_on_assignment_belonging_to_other_amil(): void
    {
        [, $assignment] = $this->makeOwnAssignment();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_cannot_check_in_on_ended_assignment(): void
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'status' => AmilAssignment::STATUS_ENDED,
        ]);

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $amil->user->givePermissionTo('attendance.create');

        $this->actingAs($amil->user, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(409);
    }

    public function test_checking_in_twice_same_day_does_not_create_duplicate_record(): void
    {
        [$amil, $assignment] = $this->makeOwnAssignment();

        $this->actingAs($amil->user, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $this->actingAs($amil->user, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $this->assertDatabaseCount('amil_attendances', 1);
    }

    public function test_check_out_records_jam_pulang_on_same_day_record(): void
    {
        [$amil, $assignment] = $this->makeOwnAssignment();

        $this->actingAs($amil->user, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response = $this->actingAs($amil->user, 'sanctum')
            ->postJson('/api/v1/attendances/check-out', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);
        $this->assertNotNull($response->json('data.attributes.jam_pulang'));
        $this->assertDatabaseCount('amil_attendances', 1);
    }

    public function test_record_non_attendance_without_check_in_times(): void
    {
        [$amil, $assignment] = $this->makeOwnAssignment();

        $response = $this->actingAs($amil->user, 'sanctum')
            ->postJson('/api/v1/attendances/non-attendance', [
                'amil_assignment_id' => $assignment->id,
                'status' => 'izin',
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Acara keluarga',
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.attributes.status', 'izin');
        $this->assertNull($response->json('data.attributes.jam_masuk'));
    }

    public function test_admin_with_manage_permission_can_check_in_on_behalf_of_other_amil(): void
    {
        [, $assignment] = $this->makeOwnAssignment();
        $admin = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/attendances/check-in', ['amil_assignment_id' => $assignment->id], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);
    }
}
