<?php

namespace Tests\Feature;

use App\Http\Services\AmilService;
use App\Http\Services\AuditService;
use App\Http\Services\MembershipService;
use App\Http\Services\MustahikService;
use App\Http\Services\RoleService;
use App\Http\Services\UserAccessService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AuditLog\AuditLog;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use App\Support\AuditSensitiveData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-AUD-02: memverifikasi event katalog benar-benar terpanggil saat operasi terkait
 * dilakukan (docs/prd/feature/09-audit-trail.md §10 test scenario terakhir).
 */
class AuditTrailIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_amil_logs_amil_created_event(): void
    {
        $targetUser = User::factory()->create();

        app(AmilService::class)->create([
            'user_id' => $targetUser->id, 'code' => 'AMIL-001', 'full_name' => 'Budi',
        ]);

        $this->assertDatabaseHas('audit_logs', ['event' => 'amil.created', 'auditable_type' => Amil::class]);
    }

    public function test_updating_amil_logs_amil_updated_event_with_diff(): void
    {
        $amil = Amil::factory()->create(['full_name' => 'Lama']);

        app(AmilService::class)->update($amil, ['full_name' => 'Baru']);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'amil.updated',
            'auditable_type' => Amil::class,
            'auditable_id' => $amil->id,
        ]);
    }

    /** BUG-AUD-02: NIK/No. KK/telepon Mustahik pernah tersimpan plaintext di old_values. */
    public function test_updating_mustahik_never_stores_sensitive_values(): void
    {
        $old = ['nik' => '7371000000000001', 'no_kk' => '7371000000000002', 'phone' => '081111111111'];
        $new = ['nik' => '7371000000000003', 'no_kk' => '7371000000000004', 'phone' => '082222222222'];
        $mustahik = Mustahik::factory()->create($old)->fresh();

        app(MustahikService::class)->update($mustahik, $new);

        $log = AuditLog::query()->where('event', 'mustahik.updated')->firstOrFail();
        $masked = array_fill_keys(array_keys($old), AuditSensitiveData::MASK);

        $this->assertEquals($masked, array_intersect_key($log->old_values, $old));
        $this->assertEquals($masked, array_intersect_key($log->new_values, $new));
    }

    public function test_ending_membership_logs_full_offboarding_event_chain(): void
    {
        $targetUser = User::factory()->create();
        $this->seed(RolesAndPermissionsSeeder::class);
        $targetUser->assignRole('super-admin');
        $amil = Amil::factory()->create(['user_id' => $targetUser->id]);
        UserAccess::factory()->create(['user_id' => $targetUser->id, 'is_active' => true]);
        $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);

        app(MembershipService::class)->end($membership);

        $this->assertDatabaseHas('audit_logs', ['event' => 'amil.membership.updated', 'auditable_type' => OrganizationMember::class]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.role.updated', 'subject_user_id' => $targetUser->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.access.revoked', 'subject_user_id' => $targetUser->id]);
    }

    public function test_creating_membership_logs_amil_membership_created_event(): void
    {
        $amil = Amil::factory()->create();

        app(MembershipService::class)->create($amil, ['starts_at' => now()->toDateString()]);

        $this->assertDatabaseHas('audit_logs', ['event' => 'amil.membership.created', 'auditable_type' => OrganizationMember::class]);
    }

    /** FR-AUD-02: Access/Role CRUD + assign/revoke, sebelumnya belum terintegrasi di luar jalur offboarding. */
    public function test_creating_role_logs_role_created_event(): void
    {
        app(RoleService::class)->create(['name' => 'ops-manager']);

        $this->assertDatabaseHas('audit_logs', ['event' => 'role.created', 'auditable_type' => Role::class]);
    }

    public function test_updating_role_logs_role_updated_event(): void
    {
        $role = Role::create(['name' => 'ops-manager', 'guard_name' => 'web']);

        app(RoleService::class)->update($role, ['name' => 'ops-lead']);

        $this->assertDatabaseHas('audit_logs', ['event' => 'role.updated', 'auditable_type' => Role::class, 'auditable_id' => $role->id]);
    }

    public function test_syncing_role_permissions_logs_only_added_and_removed_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $actor = User::factory()->create();
        $role = Role::create(['name' => 'ops-manager', 'guard_name' => 'web']);
        $role->givePermissionTo(['amil.view', 'donatur.view']);

        $this->actingAs($actor);
        app(RoleService::class)->syncPermissions($role, ['donatur.view', 'user.view', 'role.view']);

        $log = AuditLog::query()->where('event', 'role.permissions.updated')->sole();
        $this->assertSame(Role::class, $log->auditable_type);
        $this->assertSame($role->id, $log->auditable_id);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertEquals(['permissions_removed' => ['amil.view']], $log->old_values);
        $this->assertEquals(['permissions_added' => ['role.view', 'user.view']], $log->new_values);
    }

    public function test_syncing_unchanged_role_permissions_writes_no_audit_log(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $role = Role::create(['name' => 'ops-manager', 'guard_name' => 'web']);
        $role->givePermissionTo(['amil.view', 'donatur.view']);

        app(RoleService::class)->syncPermissions($role, ['donatur.view', 'amil.view']);

        $this->assertDatabaseMissing('audit_logs', ['event' => 'role.permissions.updated']);
    }

    public function test_role_permissions_are_rolled_back_when_audit_log_fails(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $role = Role::create(['name' => 'ops-manager', 'guard_name' => 'web']);
        $role->givePermissionTo('amil.view');
        $this->mock(AuditService::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('audit failed'));

        try {
            app(RoleService::class)->syncPermissions($role, ['user.view']);
            $this->fail('Expected the audit failure to bubble up.');
        } catch (RuntimeException $e) {
            $this->assertSame('audit failed', $e->getMessage());
        }

        $this->assertSame(['amil.view'], $role->fresh()->permissions->pluck('name')->all());
    }

    public function test_deleting_role_logs_role_deleted_event(): void
    {
        $role = Role::create(['name' => 'temp-role', 'guard_name' => 'web']);
        $roleId = $role->id;

        app(RoleService::class)->delete($role);

        $this->assertDatabaseHas('audit_logs', ['event' => 'role.deleted', 'auditable_type' => Role::class, 'auditable_id' => $roleId]);
    }

    public function test_assigning_role_to_user_logs_user_role_created_event(): void
    {
        $role = Role::create(['name' => 'ops-manager', 'guard_name' => 'web']);
        $targetUser = User::factory()->create();

        app(RoleService::class)->assignToUser($targetUser, 'ops-manager');

        $this->assertDatabaseHas('audit_logs', ['event' => 'user.role.created', 'subject_user_id' => $targetUser->id]);
    }

    /** §25 D-13: log `user.role.*` dimiliki unit Pelaku (assignment aktifnya), bukan unit user target. */
    public function test_user_role_log_is_owned_by_the_actor_unit(): void
    {
        Role::create(['name' => 'ops-manager', 'guard_name' => 'web']);
        $actorUnit = OrganizationUnit::factory()->create();
        $actor = Amil::factory()->create();
        AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $actor->id])->id,
            'organization_unit_id' => $actorUnit->id,
            'is_primary' => true,
        ]);
        $target = Amil::factory()->create();
        AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $target->id])->id,
            'is_primary' => true,
        ]);
        $this->actingAs($actor->user);

        app(RoleService::class)->assignToUser($target->user, 'ops-manager');

        $this->assertSame($actorUnit->id, AuditLog::query()->where('event', 'user.role.created')->sole()->organization_unit_id);
    }

    public function test_revoking_role_from_user_logs_user_role_revoked_event(): void
    {
        $role = Role::create(['name' => 'ops-manager', 'guard_name' => 'web']);
        $targetUser = User::factory()->create();
        $targetUser->assignRole($role);

        app(RoleService::class)->revokeFromUser($targetUser, 'ops-manager');

        $this->assertDatabaseHas('audit_logs', ['event' => 'user.role.revoked', 'subject_user_id' => $targetUser->id]);
    }

    public function test_creating_user_access_logs_user_access_created_event(): void
    {
        $targetUser = User::factory()->create();
        $accessLevel = AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => AccessLevel::ALL]);
        $actingUser = User::factory()->create();
        UserAccess::factory()->create(['user_id' => $actingUser->id, 'access_level_id' => $accessLevel->id, 'organization_unit_id' => null]);

        app(UserAccessService::class)->create($targetUser, ['access_level_id' => $accessLevel->id], $actingUser);

        $this->assertDatabaseHas('audit_logs', ['event' => 'user.access.created', 'subject_user_id' => $targetUser->id]);
    }

    public function test_updating_user_access_logs_user_access_updated_event(): void
    {
        $targetUser = User::factory()->create();
        $userAccess = UserAccess::factory()->create(['user_id' => $targetUser->id, 'is_active' => true]);

        app(UserAccessService::class)->update($userAccess, ['is_active' => false]);

        $this->assertDatabaseHas('audit_logs', ['event' => 'user.access.updated', 'subject_user_id' => $targetUser->id]);
    }

    public function test_deleting_user_access_logs_user_access_revoked_event(): void
    {
        $targetUser = User::factory()->create();
        $userAccess = UserAccess::factory()->create(['user_id' => $targetUser->id]);

        app(UserAccessService::class)->delete($userAccess);

        $this->assertDatabaseHas('audit_logs', ['event' => 'user.access.revoked', 'subject_user_id' => $targetUser->id]);
    }
}
