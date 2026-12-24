<?php

namespace Tests\Feature\Audit;

use App\Http\Services\AuditService;
use App\Http\Services\ContextSwitchingService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AuditLog\AuditLog;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/** FR-ACT-05 / §17.2 Konteks kerja (docs/prd/feature/09-audit-trail.md): audit ganti assignment aktif. */
class ContextSwitchingAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private AmilAssignment $primary;

    private AmilAssignment $secondary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => Amil::factory()->create(['user_id' => $this->user->id])->id]);
        $this->primary = AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => true]);
        $this->secondary = AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => false]);
        $this->user->update(['last_active_assignment_id' => $this->primary->id]);
        $this->actingAs($this->user);
    }

    public function test_switching_assignment_logs_switched_event_with_old_and_new_assignment(): void
    {
        app(ContextSwitchingService::class)->switchActiveAssignment($this->user, $this->secondary->id);

        $log = AuditLog::query()->where('event', 'user.active_assignment.switched')->sole();

        $this->assertSame(User::class, $log->auditable_type);
        $this->assertSame($this->user->id, $log->auditable_id);
        $this->assertSame(['last_active_assignment_id' => $this->primary->id], $log->old_values);
        $this->assertSame(['last_active_assignment_id' => $this->secondary->id], $log->new_values);
        $this->assertSame($this->user->id, $log->subject_user_id);
        $this->assertSame($this->secondary->organization_unit_id, $log->organization_unit_id);
    }

    public function test_switching_to_the_current_assignment_adds_no_audit_row(): void
    {
        app(ContextSwitchingService::class)->switchActiveAssignment($this->user, $this->primary->id);

        $this->assertDatabaseMissing('audit_logs', ['event' => 'user.active_assignment.switched']);
    }

    /** BR-AUD-03/04: audit gagal ditulis -> konteks kerja tidak berpindah. */
    public function test_failed_audit_rolls_back_the_switch(): void
    {
        $this->mock(AuditService::class)->shouldReceive('log')->andThrow(new RuntimeException('audit failed'));

        try {
            app(ContextSwitchingService::class)->switchActiveAssignment($this->user, $this->secondary->id);
            $this->fail('Expected the switch to fail.');
        } catch (RuntimeException) {
        }

        $this->assertSame($this->primary->id, $this->user->fresh()->last_active_assignment_id);
    }
}
