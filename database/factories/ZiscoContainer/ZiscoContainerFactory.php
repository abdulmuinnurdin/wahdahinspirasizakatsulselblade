<?php

namespace Database\Factories\ZiscoContainer;

use App\Models\Donatur\Donatur;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ZiscoContainer>
 */
class ZiscoContainerFactory extends Factory
{
    protected $model = ZiscoContainer::class;

    public function definition(): array
    {
        return [
            'type' => ZiscoContainer::TYPE_PUNDI,
            // Prefix X- supaya tidak bentrok dengan kode dari counter service (PS-/KA-).
            'code' => 'X-'.Str::padLeft((string) fake()->unique()->numberBetween(1, 999999), 6, '0'),
            'donatur_id' => Donatur::factory(),
            'organization_unit_id' => OrganizationUnit::factory(),
            'status' => ZiscoContainer::STATUS_ACTIVE,
            'pickup_interval_days' => ZiscoContainer::DEFAULT_PICKUP_INTERVAL_DAYS,
            'preferred_amil_id' => null,
            'placed_at' => now()->toDateString(),
            'location_note' => null,
        ];
    }

    public function kotakAmal(): static
    {
        return $this->state(['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
    }
}
