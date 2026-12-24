<?php

namespace App\JsonApi\Serializers;

use App\Models\DonaturType\DonaturType;

/** Mengubah jenis Donatur menjadi resource JSON:API bertipe `donatur-types`. */
final class DonaturTypeSerializer
{
    public static function resource(DonaturType $donaturType): array
    {
        return [
            'type' => 'donatur-types',
            'id' => (string) $donaturType->getKey(),
            'attributes' => [
                'name' => $donaturType->name,
                'is_active' => $donaturType->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $donaturTypes): array
    {
        $result = [];

        foreach ($donaturTypes as $donaturType) {
            $result[] = self::resource($donaturType);
        }

        return $result;
    }
}
