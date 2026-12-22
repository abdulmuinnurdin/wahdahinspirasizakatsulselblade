<?php

namespace Tests\Unit\Services;

use App\Http\Services\AuditService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuditService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AuditService::class);
    }

    public function test_log_records_actor_and_values(): void
    {
        $actor = User::factory()->create(['name' => 'Admin Satu']);
        $this->actingAs($actor);
        $amil = Amil::factory()->create();

        $log = $this->service->log('amil.updated', $amil, ['full_name' => 'Lama'], ['full_name' => 'Baru']);

        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame('Admin Satu', $log->actor_name);
        $this->assertSame(['full_name' => 'Lama'], $log->old_values);
        $this->assertSame(['full_name' => 'Baru'], $log->new_values);
        $this->assertNotEmpty($log->trace_id);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'amil.updated',
            'auditable_type' => Amil::class,
            'auditable_id' => $amil->id,
        ]);
    }

    /** BR-AUD-05: field sensitif tidak pernah masuk audit log meski dikirim. */
    public function test_redacted_fields_are_stripped(): void
    {
        $amil = Amil::factory()->create();

        $log = $this->service->log('amil.updated', $amil, null, ['password' => 'secret', 'token' => 'abc', 'full_name' => 'Baru']);

        $this->assertArrayNotHasKey('password', $log->new_values);
        $this->assertArrayNotHasKey('token', $log->new_values);
        $this->assertSame('Baru', $log->new_values['full_name']);
    }

    /** Kredensial akun (remember token, 2FA) juga dibuang dari kedua sisi, bukan hanya password. */
    public function test_account_credentials_are_stripped_from_old_and_new_values(): void
    {
        $user = User::factory()->create();
        $credentials = [
            'password' => 'hash-lama',
            'remember_token' => 'remember-abc',
            'two_factor_secret' => 'totp-secret',
            'two_factor_recovery_codes' => ['code-1', 'code-2'],
            'name' => 'Nama',
        ];

        $log = $this->service->log('user.updated', $user, $credentials, $credentials);

        $this->assertSame(['name' => 'Nama'], $log->old_values);
        $this->assertSame(['name' => 'Nama'], $log->new_values);
    }

    /** BR-ACT-12: user agent lebih panjang dari kolomnya tidak boleh menggagalkan mutasi. */
    public function test_long_user_agent_is_truncated_to_column_length(): void
    {
        request()->headers->set('User-Agent', str_repeat('x', 1000));

        $log = $this->service->log('amil.updated', Amil::factory()->create());

        $this->assertSame(255, mb_strlen($log->user_agent));
    }

    public function test_log_records_subject_user_snapshot(): void
    {
        $subject = User::factory()->create(['name' => 'Subjek User']);
        $amil = Amil::factory()->create();

        $log = $this->service->log('user.access.revoked', $amil, null, null, 'Membership diakhiri', $subject->id);

        $this->assertSame($subject->id, $log->subject_user_id);
        $this->assertSame('Subjek User', $log->subject_user_name);
        $this->assertSame('Membership diakhiri', $log->reason);
    }

    /** BR-ACT-15: Unit Pemilik Log = unit Data Terkait saat kejadian. */
    public function test_log_fills_organization_unit_from_the_record(): void
    {
        $this->actingAs($this->actorWithActiveAssignmentIn(OrganizationUnit::factory()->create()));
        $assignment = AmilAssignment::factory()->create();

        $log = $this->service->log('amil.assignment.created', $assignment, null, []);

        $this->assertSame($assignment->organization_unit_id, $log->organization_unit_id);
    }

    public function test_log_falls_back_to_the_actor_active_assignment_unit(): void
    {
        $actorUnit = OrganizationUnit::factory()->create();
        $actor = $this->actorWithActiveAssignmentIn($actorUnit);
        $this->actingAs($actor);

        $log = $this->service->log('user.two_factor.enabled', $actor, null, []);

        $this->assertSame($actorUnit->id, $log->organization_unit_id);
    }

    public function test_log_keeps_the_organization_unit_passed_by_the_caller(): void
    {
        $explicitUnit = OrganizationUnit::factory()->create();
        $assignment = AmilAssignment::factory()->create();

        $log = $this->service->log('amil.assignment.created', $assignment, null, [], organizationUnitId: $explicitUnit->id);

        $this->assertSame($explicitUnit->id, $log->organization_unit_id);
    }

    /** BR-ACT-16: tanpa unit dari data maupun pelaku, baris tetap tersimpan tanpa unit. */
    public function test_log_without_record_or_actor_unit_has_no_organization_unit(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);

        $log = $this->service->log('user.two_factor.enabled', $actor, null, []);

        $this->assertNull($log->organization_unit_id);
    }

    /** Snapshot: log lama tidak ikut pindah saat data pindah unit. */
    public function test_log_unit_is_not_recomputed_when_the_record_moves(): void
    {
        $assignment = AmilAssignment::factory()->create();
        $originalUnitId = $assignment->organization_unit_id;
        $log = $this->service->log('amil.assignment.created', $assignment, null, []);

        $assignment->update(['organization_unit_id' => OrganizationUnit::factory()->create()->id]);

        $this->assertSame($originalUnitId, $log->fresh()->organization_unit_id);
    }

    private function actorWithActiveAssignmentIn(OrganizationUnit $unit): User
    {
        $actor = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $actor->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $amil->id])->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => true,
        ]);

        return $actor;
    }
}
