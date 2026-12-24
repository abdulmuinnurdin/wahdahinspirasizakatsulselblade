<?php

namespace Tests\Unit\Models;

use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** docs/prd/feature/22-penghimpunan-transaksi.md §4.4, BR-PHM-12. */
class PickupScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_is_computed_from_open_status_and_past_date(): void
    {
        $overdue = PickupSchedule::factory()->overdue()->create();
        $upcoming = PickupSchedule::factory()->create();
        $today = PickupSchedule::factory()->create(['scheduled_date' => today()->toDateString()]);
        $completedPast = PickupSchedule::factory()->overdue()->completed()->create();

        $this->assertTrue($overdue->isOverdue());
        $this->assertSame(PickupSchedule::DISPLAY_OVERDUE, $overdue->displayStatus());
        $this->assertFalse($upcoming->isOverdue());
        $this->assertFalse($today->isOverdue());
        $this->assertFalse($completedPast->isOverdue());
        $this->assertSame(PickupSchedule::STATUS_COMPLETED, $completedPast->displayStatus());
    }

    public function test_database_allows_only_one_open_schedule_per_container(): void
    {
        $container = ZiscoContainer::factory()->create();
        PickupSchedule::factory()->completed()->create(['zisco_container_id' => $container->id]);
        PickupSchedule::factory()->postponed()->create(['zisco_container_id' => $container->id]);
        PickupSchedule::factory()->create(['zisco_container_id' => $container->id]);

        $this->expectException(QueryException::class);

        PickupSchedule::factory()->create(['zisco_container_id' => $container->id]);
    }

    public function test_open_relation_returns_scheduled_only(): void
    {
        $container = ZiscoContainer::factory()->create();
        PickupSchedule::factory()->completed()->create(['zisco_container_id' => $container->id]);
        $open = PickupSchedule::factory()->create(['zisco_container_id' => $container->id]);

        $this->assertTrue($container->openPickupSchedule->is($open));
        $this->assertCount(2, $container->pickupSchedules);
    }
}
