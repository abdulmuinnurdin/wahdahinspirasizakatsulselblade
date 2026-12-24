<?php

namespace App\JsonApi\Serializers;

use App\Models\City\City;

/** Mengubah Kota/Kabupaten menjadi resource JSON:API bertipe `cities`. */
final class CitySerializer
{
    /** Bentuk JSON:API satu Kota/Kabupaten. */
    public static function resource(City $city): array
    {
        return [
            'type' => 'cities',
            'id' => (string) $city->getKey(),
            'attributes' => [
                'code' => $city->code,
                'name' => $city->name,
                'is_active' => $city->is_active,
            ],
            'relationships' => [
                'province' => [
                    'data' => $city->province_id ? ['type' => 'provinces', 'id' => (string) $city->province_id] : null,
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $cities): array
    {
        $result = [];

        foreach ($cities as $city) {
            $result[] = self::resource($city);
        }

        return $result;
    }
}
