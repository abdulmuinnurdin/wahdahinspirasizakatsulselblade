<?php

namespace Database\Factories\AmilEmployment;

use App\Models\Amil\Amil;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\EmploymentType\EmploymentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilEmployment>
 */
class AmilEmploymentFactory extends Factory
{
    protected $model = AmilEmployment::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'employment_type_id' => EmploymentType::factory(),
            'status' => AmilEmployment::STATUS_ACTIVE,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'contract_number' => null,
            'notes' => null,
        ];
    }
}
