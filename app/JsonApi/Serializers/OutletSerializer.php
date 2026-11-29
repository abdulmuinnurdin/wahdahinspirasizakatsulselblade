<?php

namespace App\JsonApi\Serializers;

use App\Models\Outlet\Outlet;

final class OutletSerializer
{
    public static function resource(Outlet $outlet): array
    {
        return [
            'type' => 'outlets',
            'id' => (string) $outlet->getKey(),
            'attributes' => [
                'code' => $outlet->code,
                'name' => $outlet->name,
                'is_active' => $outlet->is_active,
            ],
            'relationships' => [
                'city' => [
                    'data' => $outlet->city_id ? ['type' => 'cities', 'id' => (string) $outlet->city_id] : null,
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $outlets): array
    {
        $result = [];

        foreach ($outlets as $outlet) {
            $result[] = self::resource($outlet);
        }

        return $result;
    }
}
