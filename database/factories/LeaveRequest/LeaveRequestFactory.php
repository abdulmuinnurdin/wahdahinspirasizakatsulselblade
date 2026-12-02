<?php

namespace Database\Factories\LeaveRequest;

use App\Models\Amil\Amil;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'leave_type_id' => LeaveType::factory(),
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => LeaveRequest::STATUS_PENDING,
            'approver_user_id' => null,
            'reason' => fake()->sentence(),
            'rejection_reason' => null,
        ];
    }
}
