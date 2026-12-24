<?php

namespace App\JsonApi\Serializers;

use App\Models\Position\Position;

/** Mengubah jabatan menjadi resource JSON:API bertipe `positions`. */
final class PositionSerializer
{
    /** Bentuk JSON:API satu jabatan. */
    public static function resource(Position $position): array
    {
        return [
            'type' => 'positions',
            'id' => (string) $position->getKey(),
            'attributes' => [
                'code' => $position->code,
                'name' => $position->name,
                'is_active' => $position->is_active,
                'eligible_unit_types' => $position->eligibleUnitTypes->pluck('unit_type')->values()->all(),
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $positions): array
    {
        $result = [];

        foreach ($positions as $position) {
            $result[] = self::resource($position);
        }

        return $result;
    }
}
