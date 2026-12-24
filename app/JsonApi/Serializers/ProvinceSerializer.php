<?php

namespace App\JsonApi\Serializers;

use App\Models\Province\Province;

/** Mengubah Provinsi menjadi resource JSON:API bertipe `provinces`. */
final class ProvinceSerializer
{
    /** Bentuk JSON:API satu Provinsi. */
    public static function resource(Province $province): array
    {
        return [
            'type' => 'provinces',
            'id' => (string) $province->getKey(),
            'attributes' => [
                'code' => $province->code,
                'name' => $province->name,
                'is_active' => $province->is_active,
            ],
            'relationships' => [
                'country' => [
                    'data' => $province->country_id ? ['type' => 'countries', 'id' => (string) $province->country_id] : null,
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $provinces): array
    {
        $result = [];

        foreach ($provinces as $province) {
            $result[] = self::resource($province);
        }

        return $result;
    }
}
