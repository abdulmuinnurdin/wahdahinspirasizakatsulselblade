<?php

namespace Database\Factories\LeaveType;

use App\Models\LeaveType\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveType>
 */
class LeaveTypeFactory extends Factory
{
    protected $model = LeaveType::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('LEAVE-????'),
            'name' => fake()->word(),
            'is_active' => true,
        ];
    }
}
