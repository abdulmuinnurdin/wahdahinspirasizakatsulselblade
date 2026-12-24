<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilAssignment\AmilAssignment;
use App\Support\ApiFormat;

/** Mengubah assignment Amil menjadi resource JSON:API bertipe `amil-assignments`. */
final class AmilAssignmentSerializer
{
    /** Bentuk JSON:API satu assignment Amil. */
    public static function resource(AmilAssignment $assignment): array
    {
        return [
            'type' => 'amil-assignments',
            'id' => (string) $assignment->getKey(),
            'attributes' => [
                'organization_member_id' => $assignment->organization_member_id,
                'organization_unit_id' => $assignment->organization_unit_id,
                'organization_unit_name' => $assignment->organizationUnit?->name,
                'position_id' => $assignment->position_id,
                'position_name' => $assignment->position?->name,
                'is_primary' => $assignment->is_primary,
                'status' => $assignment->status,
                'starts_at' => $assignment->starts_at?->toDateString(),
                'starts_at_formatted' => ApiFormat::date($assignment->starts_at),
                'ends_at' => $assignment->ends_at?->toDateString(),
                'ends_at_formatted' => ApiFormat::date($assignment->ends_at),
                'reason' => $assignment->reason,
                'notes' => $assignment->notes,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $assignments): array
    {
        $result = [];

        foreach ($assignments as $assignment) {
            $result[] = self::resource($assignment);
        }

        return $result;
    }
}
