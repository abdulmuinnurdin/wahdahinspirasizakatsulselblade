<?php

namespace Database\Factories\AuditLog;

use App\Models\AuditLog\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'actor_name' => fake()->name(),
            'subject_user_id' => null,
            'subject_user_name' => null,
            'organization_unit_id' => null,
            'event' => 'amil.created',
            'auditable_type' => 'App\\Models\\Amil\\Amil',
            'auditable_id' => 1,
            'old_values' => null,
            'new_values' => null,
            'reason' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'trace_id' => fake()->uuid(),
        ];
    }
}
