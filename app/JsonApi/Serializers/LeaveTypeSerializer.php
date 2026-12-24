<?php

namespace App\JsonApi\Serializers;

use App\Models\LeaveType\LeaveType;

/** Mengubah jenis cuti menjadi resource JSON:API bertipe `leave-types`. */
final class LeaveTypeSerializer
{
    /** Bentuk JSON:API satu jenis cuti. */
    public static function resource(LeaveType $leaveType): array
    {
        return [
            'type' => 'leave-types',
            'id' => (string) $leaveType->getKey(),
            'attributes' => [
                'code' => $leaveType->code,
                'name' => $leaveType->name,
                'is_active' => $leaveType->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $leaveTypes): array
    {
        $result = [];

        foreach ($leaveTypes as $leaveType) {
            $result[] = self::resource($leaveType);
        }

        return $result;
    }
}
