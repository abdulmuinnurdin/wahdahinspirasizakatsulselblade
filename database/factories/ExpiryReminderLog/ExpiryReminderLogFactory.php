<?php

namespace Database\Factories\ExpiryReminderLog;

use App\Models\ExpiryReminderLog\ExpiryReminderLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpiryReminderLog>
 */
class ExpiryReminderLogFactory extends Factory
{
    protected $model = ExpiryReminderLog::class;

    public function definition(): array
    {
        return [
            'source_type' => 'document',
            'source_id' => fake()->unique()->numberBetween(1, 1000000),
            'reminded_at' => now(),
        ];
    }
}
