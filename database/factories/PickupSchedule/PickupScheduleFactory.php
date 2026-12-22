<?php

namespace Database\Factories\PickupSchedule;

use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickupSchedule>
 */
class PickupScheduleFactory extends Factory
{
    protected $model = PickupSchedule::class;

    public function definition(): array
    {
        return [
            'zisco_container_id' => ZiscoContainer::factory(),
            'scheduled_date' => now()->addDays(7)->toDateString(),
            'amil_id' => null,
            'origin' => PickupSchedule::ORIGIN_AUTO,
            'status' => PickupSchedule::STATUS_SCHEDULED,
        ];
    }

    public function overdue(): static
    {
        return $this->state(['scheduled_date' => now()->subDays(3)->toDateString()]);
    }

    public function completed(): static
    {
        return $this->state([
            'status' => PickupSchedule::STATUS_COMPLETED,
            'completed_at' => now(),
            'collected_amount' => 0,
        ]);
    }

    public function postponed(): static
    {
        return $this->state(['status' => PickupSchedule::STATUS_POSTPONED, 'postponed_reason' => 'Rumah kosong']);
    }
}
