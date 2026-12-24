<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilAttendance\AmilAttendance;
use App\Support\ApiFormat;

/** Mengubah absensi menjadi resource JSON:API bertipe `amil-attendances`. */
final class AmilAttendanceSerializer
{
    /** Bentuk JSON:API satu absensi. */
    public static function resource(AmilAttendance $attendance): array
    {
        return [
            'type' => 'amil-attendances',
            'id' => (string) $attendance->getKey(),
            'attributes' => [
                'amil_assignment_id' => $attendance->amil_assignment_id,
                'tanggal' => $attendance->tanggal?->toDateString(),
                'tanggal_formatted' => ApiFormat::date($attendance->tanggal),
                'jam_masuk' => $attendance->jam_masuk,
                'jam_pulang' => $attendance->jam_pulang,
                'status' => $attendance->status,
                'keterangan' => $attendance->keterangan,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $attendances): array
    {
        $result = [];

        foreach ($attendances as $attendance) {
            $result[] = self::resource($attendance);
        }

        return $result;
    }
}
