<?php

namespace Tests\Unit\Seeders;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\AuditLog\AuditLog;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScenarioSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 04:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_donation_scenarios_cover_every_status(): void
    {
        $this->seed(ScenarioSeeder::class);

        $this->assertEquals(
            ['cancel_requested' => 1, 'cancelled' => 2, 'success' => 12],
            DonationTransaction::query()->selectRaw('status, count(*) as total')->groupBy('status')->orderBy('status')->pluck('total', 'status')->all(),
        );
        $this->assertSame(5, DonationTransaction::query()->whereNotNull('verified_at')->count());
        $this->assertSame(0, DonationTransaction::query()->whereColumn('verified_by', 'recorded_by')->count());
        $this->assertSame(1, DonationTransaction::query()->where('is_anonymous', true)->count());
    }

    public function test_disbursement_scenarios_cover_every_status_and_wait_at_the_expected_tier(): void
    {
        $this->seed(ScenarioSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['approved', 'disbursed', 'in_review', 'rejected', 'submitted'],
            ProgramDisbursement::query()->pluck('status')->all(),
        );
        $this->assertSame('kota-parepare', $this->currentTierCode('in_review'));
        $this->assertSame('gerai-parepare', $this->currentTierCode('submitted'));
    }

    public function test_pickup_scenarios_leave_overdue_due_today_and_unassigned_schedules(): void
    {
        $this->seed(ScenarioSeeder::class);

        $open = PickupSchedule::query()->open()->get();

        $this->assertSame(2, $open->filter(fn ($schedule) => $schedule->scheduled_date->toDateString() < '2026-12-23')->count());
        $this->assertSame(1, $open->filter(fn ($schedule) => $schedule->scheduled_date->toDateString() === '2026-12-23')->count());
        $this->assertSame(1, $open->whereNull('amil_id')->count());
    }

    public function test_outlet_user_scope_excludes_the_other_outlet(): void
    {
        $this->seed(ScenarioSeeder::class);

        $user = User::query()->where('email', 'petugas.parepare.skenario@example.com')->firstOrFail();
        $service = app(OrganizationUnitAccessService::class);

        $this->assertTrue($service->canAccessUnit($user, $this->unitId('gerai-parepare')));
        $this->assertFalse($service->canAccessUnit($user, $this->unitId('gerai-makassar')));
    }

    public function test_ended_membership_revokes_roles_and_access(): void
    {
        $this->seed(ScenarioSeeder::class);

        $user = User::query()->where('email', 'petugas.berhenti.skenario@example.com')->firstOrFail();

        $this->assertCount(0, $user->roles);
        $this->assertSame(0, $user->userAccesses()->where('is_active', true)->count());
    }

    public function test_running_twice_changes_nothing(): void
    {
        $this->seed(ScenarioSeeder::class);
        $tables = ['users', 'amils', 'donaturs', 'mustahiks', 'programs', 'donation_transactions', 'pickup_schedules', 'audit_logs', 'notifications'];
        $before = array_map(fn ($table) => DB::table($table)->count(), $tables);

        $this->seed(ScenarioSeeder::class);

        $this->assertSame($before, array_map(fn ($table) => DB::table($table)->count(), $tables));
    }

    public function test_existing_roles_are_not_modified(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Role::create(['name' => 'ketua-unit', 'guard_name' => 'web'])
            ->syncPermissions(['program-disbursement.approve', 'program-disbursement.view', 'leave.view']);

        $this->seed(ScenarioSeeder::class);

        $this->assertCount(3, Role::findByName('ketua-unit', 'web')->permissions);
    }

    public function test_runs_when_there_are_several_super_admins(): void
    {
        $first = User::query()->where('email', 'test@example.com')->firstOrFail();
        $second = User::factory()->create();
        $second->assignRole(Role::findByName('super-admin', 'web'));
        $second->userAccesses()->create($first->userAccesses()->firstOrFail()->only(['access_level_id', 'organization_unit_id', 'is_active']));

        $this->seed(ScenarioSeeder::class);

        $this->assertDatabaseCount('donation_transactions', 15);
    }

    public function test_no_mail_is_sent_and_runtime_state_is_restored(): void
    {
        Mail::fake();
        $config = [config('queue.default'), config('mail.default'), config('broadcasting.default')];

        $this->seed(ScenarioSeeder::class);

        Mail::assertNothingOutgoing();
        $this->assertSame($config, [config('queue.default'), config('mail.default'), config('broadcasting.default')]);
        $this->assertSame('2026-12-23 04:00:00', now()->toDateTimeString());
        $this->assertGuest();
        $this->assertGreaterThan(0, AuditLog::query()->where('event', 'donation_transaction.created')->count());
    }

    private function currentTierCode(string $status): ?string
    {
        $unitId = ProgramDisbursement::query()->where('status', $status)->value('current_tier_organization_unit_id');

        return OrganizationUnit::query()->whereKey($unitId)->value('code');
    }

    private function unitId(string $code): int
    {
        return (int) OrganizationUnit::query()->where('code', $code)->value('id');
    }
}
