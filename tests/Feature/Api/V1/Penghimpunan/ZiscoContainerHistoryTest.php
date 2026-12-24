<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * Detail/History Pundi Sedekah & Kotak Amal (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-03/04/11 no. 3): total terhimpun, riwayat jadwal semua status, dan History Android.
 */
class ZiscoContainerHistoryTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const VIEWER_PERMISSIONS = ['zisco-container.view', 'donation-transaction.view'];

    private User $viewer;

    private User $admin;

    private User $containerOnly;

    private User $outsider;

    private ZiscoContainer $container;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->cashMethod();

        $this->viewer = $this->unitUser($this->units['outletA'], self::VIEWER_PERMISSIONS, withAssignment: false);
        $this->admin = $this->unitUser($this->units['outletA'], [...self::VIEWER_PERMISSIONS, 'pickup-schedule.record-on-behalf'], withAssignment: false);
        $this->containerOnly = $this->unitUser($this->units['outletA'], ['zisco-container.view'], withAssignment: false);
        $this->outsider = $this->unitUser($this->units['outletB'], [...self::VIEWER_PERMISSIONS, 'pickup-schedule.record-on-behalf'], withAssignment: false);

        $this->container = ZiscoContainer::factory()->create([
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_id' => $this->donaturIn(0)->id,
        ]);
    }

    private function completedSchedule(string $date): PickupSchedule
    {
        return PickupSchedule::factory()->completed()->create([
            'zisco_container_id' => $this->container->id,
            'scheduled_date' => $date,
            'completed_at' => $date.' 03:00:00',
        ]);
    }

    private function transaction(PickupSchedule $schedule, int $amount, string $status = DonationTransaction::STATUS_SUCCESS): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'source' => DonationTransaction::SOURCE_ZISCO,
            'organization_unit_id' => $this->container->organization_unit_id,
            'donatur_id' => $this->container->donatur_id,
            'zisco_container_id' => $this->container->id,
            'pickup_schedule_id' => $schedule->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED)->id,
            'amount' => $amount,
            'received_date' => $schedule->scheduled_date->toDateString(),
            'status' => $status,
        ]);
    }

    /** @return array{corrected: PickupSchedule, recorded: PickupSchedule, open: PickupSchedule} */
    private function history(): array
    {
        $corrected = $this->completedSchedule('2026-11-20');
        $this->transaction($corrected, 100000, DonationTransaction::STATUS_CANCELLED);
        $recorded = $this->completedSchedule('2026-12-20');
        $this->transaction($recorded, 50000);
        $open = PickupSchedule::factory()->create(['zisco_container_id' => $this->container->id, 'scheduled_date' => '2027-01-19']);

        return ['corrected' => $corrected, 'recorded' => $recorded, 'open' => $open];
    }

    private function getAs(User $user, string $url)
    {
        return $this->actingAs($user, 'sanctum')->getJson($url, ['Accept' => self::MEDIA_TYPE]);
    }

    public function test_container_list_and_detail_show_total_collected_excluding_cancelled(): void
    {
        $this->history();

        $this->getAs($this->viewer, '/api/v1/zisco-containers?filter[type]=pundi')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.total_collected', '50000.00');

        $this->getAs($this->viewer, "/api/v1/zisco-containers/{$this->container->id}")
            ->assertOk()
            ->assertJsonPath('data.attributes.total_collected', '50000.00')
            ->assertJsonPath('data.attributes.total_collected_formatted', 'Rp. 50.000,-');
    }

    public function test_pickup_schedules_lists_all_statuses_newest_first_with_correction_flag(): void
    {
        $schedules = $this->history();
        PickupSchedule::factory()->create(['zisco_container_id' => ZiscoContainer::factory()->create(['organization_unit_id' => $this->units['outletA']->id])->id]);

        $response = $this->getAs($this->admin, "/api/v1/zisco-containers/{$this->container->id}/pickup-schedules")
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', (string) $schedules['open']->id)
            ->assertJsonPath('data.1.id', (string) $schedules['recorded']->id)
            ->assertJsonPath('data.2.id', (string) $schedules['corrected']->id)
            ->assertJsonPath('data.0.meta.can_correct', false)
            ->assertJsonPath('data.1.attributes.counted_transaction_count', 1)
            ->assertJsonPath('data.1.meta.can_correct', false)
            ->assertJsonPath('data.2.attributes.transaction_count', 1)
            ->assertJsonPath('data.2.attributes.counted_transaction_count', 0)
            ->assertJsonPath('data.2.meta.can_correct', true);

        // Tanpa permission koreksi: tetap bisa melihat, tetapi tidak bisa mengoreksi.
        $this->getAs($this->viewer, "/api/v1/zisco-containers/{$this->container->id}/pickup-schedules")
            ->assertOk()
            ->assertJsonPath('data.2.meta.can_correct', false);

        $this->recordApiExample('v1', 'Zisco Containers', 'List Container Pickup Schedules', 'GET', '/api/v1/zisco-containers/{id}/pickup-schedules', $response);
    }

    public function test_history_returns_container_schedules_transactions_and_summary(): void
    {
        $this->history();

        $response = $this->getAs($this->viewer, "/api/v1/zisco-containers/{$this->container->id}/history")
            ->assertOk()
            ->assertJsonPath('data.type', 'zisco-containers')
            ->assertJsonPath('data.relationships.pickup-schedules.meta.total', 3)
            ->assertJsonPath('data.relationships.donation-transactions.meta.total', 2)
            ->assertJsonPath('meta.summary.success.amount', '50000.00')
            ->assertJsonPath('meta.summary.cancelled.amount', '100000.00');

        $types = array_count_values(array_column($response->json('included'), 'type'));
        $this->assertSame(3, $types['pickup-schedules']);
        $this->assertSame(2, $types['donation-transactions']);
        $this->assertArrayNotHasKey('zisco-containers', $types, 'Resource primer tidak boleh diulang di included.');

        $this->recordApiExample('v1', 'Zisco Containers', 'Container History', 'GET', '/api/v1/zisco-containers/{id}/history', $response);
    }

    public function test_history_without_transaction_permission_omits_transactions(): void
    {
        $this->history();

        $response = $this->getAs($this->containerOnly, "/api/v1/zisco-containers/{$this->container->id}/history")
            ->assertOk()
            ->assertJsonMissingPath('data.relationships.donation-transactions')
            ->assertJsonMissingPath('meta');

        $this->assertNotContains('donation-transactions', array_column($response->json('included'), 'type'));
    }

    public function test_out_of_scope_user_cannot_view_history(): void
    {
        $this->getAs($this->outsider, "/api/v1/zisco-containers/{$this->container->id}/pickup-schedules")->assertForbidden();
        $this->getAs($this->outsider, "/api/v1/zisco-containers/{$this->container->id}/history")->assertForbidden();
    }
}
