<?php

namespace Database\Factories\AmilAttendance;

use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilAttendance>
 */
class AmilAttendanceFactory extends Factory
{
    protected $model = AmilAttendance::class;

    public function definition(): array
    {
        return [
            'amil_assignment_id' => AmilAssignment::factory(),
            'tanggal' => now()->toDateString(),
            'jam_masuk' => '08:00:00',
            'jam_pulang' => null,
            'status' => AmilAttendance::STATUS_HADIR,
            'keterangan' => null,
        ];
    }
}
