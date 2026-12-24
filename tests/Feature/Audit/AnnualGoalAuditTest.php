<?php

namespace Tests\Feature\Audit;

use App\Http\Services\AnnualGoalService;
use App\Http\Services\AuditService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AnnualGoal\AnnualGoal;
use App\Models\AuditLog\AuditLog;
use App\Models\OrganizationMember\OrganizationMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/** FR-ACT-05 / §17.2 Program (docs/prd/feature/09-audit-trail.md): audit Goals Tahunan. */
class AnnualGoalAuditTest extends TestCase
{
    use RefreshDatabase;

    /** §25 D-13: Goals Tahunan data global -> tanpa unit walau Pelaku punya assignment aktif. */
    public function test_creating_annual_goal_logs_created_event_without_unit(): void
    {
        $amil = Amil::factory()->create();
        AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $amil->id])->id,
            'is_primary' => true,
            'status' => AmilAssignment::STATUS_ACTIVE,
        ]);
        $this->actingAs($amil->user);

        $annualGoal = app(AnnualGoalService::class)->create(['year' => 2027, 'name' => 'Goals 2027', 'target_amount' => 1000000]);

        $log = AuditLog::query()->where('event', 'annual_goal.created')->sole();

        $this->assertSame($annualGoal->id, $log->auditable_id);
        $this->assertNull($log->old_values);
        $this->assertSame('Goals 2027', $log->new_values['name']);
        $this->assertSame(AnnualGoal::STATUS_DRAFT, $log->new_values['status']);
        $this->assertNull($log->organization_unit_id);
    }

    public function test_updating_annual_goal_logs_only_changed_fields_with_values_before_change(): void
    {
        $annualGoal = AnnualGoal::factory()->create(['name' => 'Lama', 'status' => AnnualGoal::STATUS_DRAFT])->fresh();

        app(AnnualGoalService::class)->update($annualGoal, ['name' => 'Baru', 'status' => AnnualGoal::STATUS_DRAFT]);

        $log = AuditLog::query()->where('event', 'annual_goal.updated')->sole();

        $this->assertSame(['name' => 'Lama'], $log->old_values);
        $this->assertSame(['name' => 'Baru'], $log->new_values);
    }

    /** BR-AUD-03/04: audit gagal ditulis -> perubahan ikut batal. */
    public function test_failed_audit_rolls_back_the_update(): void
    {
        $annualGoal = AnnualGoal::factory()->create(['name' => 'Lama'])->fresh();
        $this->mock(AuditService::class)->shouldReceive('log')->andThrow(new RuntimeException('audit failed'));

        try {
            app(AnnualGoalService::class)->update($annualGoal, ['name' => 'Baru']);
            $this->fail('Expected the update to fail.');
        } catch (RuntimeException) {
        }

        $this->assertSame('Lama', $annualGoal->fresh()->name);
    }
}
