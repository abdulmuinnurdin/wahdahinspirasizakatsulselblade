<?php

namespace Tests\Unit\Services;

use App\Http\Services\AuditService;
use App\Models\Amil\Amil;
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

        $this->service = new AuditService;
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
}
