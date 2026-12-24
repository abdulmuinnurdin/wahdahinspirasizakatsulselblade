<?php

namespace Tests\Unit\Services;

use App\Http\Services\MobilePickupScheduleService;
use App\Models\Amil\Amil;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** "Jadwal saya" Android (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-11 butir 1–3). */
class MobilePickupScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private MobilePickupScheduleService $service;

    private Amil $amil;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->service = app(MobilePickupScheduleService::class);
        $this->amil = Amil::factory()->create(['user_id' => User::factory()->create()->id]);
    }

    private function schedule(string $date, array $attributes = [], ?ZiscoContainer $container = null): PickupSchedule
    {
        return PickupSchedule::factory()->create([
            'zisco_container_id' => ($container ?? ZiscoContainer::factory()->create())->id,
            'scheduled_date' => $date,
            'amil_id' => $this->amil->id,
            ...$attributes,
        ]);
    }

    public function test_summary_splits_open_schedules_at_today_boundaries(): void
    {
        $this->schedule('2026-12-21');
        $this->schedule('2026-12-22');
        $this->schedule('2026-12-23');
        $this->schedule('2026-12-22', ['status' => PickupSchedule::STATUS_POSTPONED, 'postponed_reason' => 'Tutup']);
        $this->schedule('2026-12-22', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => '2026-12-22 00:00:00', 'collected_amount' => 1000.5]);
        $this->schedule('2026-12-21', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => '2026-12-21 23:59:59', 'collected_amount' => 9000]);

        $this->assertSame(
            ['today' => 1, 'overdue' => 1, 'upcoming' => 1, 'completed_today' => 1, 'collected_today' => '1000.50'],
            $this->service->summary($this->amil->id),
        );
    }

    public function test_summary_logs_with_trace_id(): void
    {
        Log::shouldReceive('channel')->with('api')->andReturnSelf();
        Log::shouldReceive('info')->once()->withArgs(fn (string $message, array $context) => str_contains($message, '[MobilePickupScheduleService]')
            && str_contains($message, 'summary : SUCCESS')
            && filled($context['trace_id'] ?? null)
            && $context['amil_id'] === $this->amil->id);

        $this->service->summary($this->amil->id);
    }

    public function test_mine_ignores_other_amils_and_orders_by_date(): void
    {
        $later = $this->schedule('2026-12-30');
        $earlier = $this->schedule('2026-12-24');
        $this->schedule('2026-12-23', ['amil_id' => null]);

        $result = $this->service->mine($this->amil->id, [], 10, 1);

        $this->assertSame([$earlier->id, $later->id], $result->getCollection()->modelKeys());
    }

    public function test_detail_history_excludes_current_schedule_and_respects_size(): void
    {
        config(['masterdata.page_size.mobile_pickup_history' => 2]);
        $container = ZiscoContainer::factory()->create();

        foreach (['2026-09-22', '2026-10-22', '2026-11-22'] as $date) {
            $this->schedule($date, ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => $date, 'collected_amount' => 0], $container);
        }

        $current = $this->schedule('2026-12-22', container: $container);

        $detail = $this->service->detail($current);

        $this->assertCount(2, $detail['history']);
        $this->assertNotContains($current->id, $detail['history']->modelKeys());
        $this->assertSame(['2026-11-22', '2026-10-22'], $detail['history']->map(fn ($item) => $item->scheduled_date->toDateString())->all());
        $this->assertSame(3, $detail['history_total']);
        $this->assertTrue($detail['schedule']->relationLoaded('ziscoContainer'));
    }
}
