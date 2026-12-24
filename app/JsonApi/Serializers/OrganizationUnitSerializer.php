<?php

namespace App\JsonApi\Serializers;

use App\Models\OrganizationUnit\OrganizationUnit;

/** Mengubah Organization Unit menjadi resource JSON:API bertipe `organization-units`. */
final class OrganizationUnitSerializer
{
    /** Bentuk JSON:API satu Organization Unit. */
    public static function resource(OrganizationUnit $unit, array $meta = []): array
    {
        $resource = [
            'type' => 'organization-units',
            'id' => (string) $unit->getKey(),
            'attributes' => [
                'unit_type' => $unit->unit_type,
                'code' => $unit->code,
                'name' => $unit->name,
                'is_active' => $unit->is_active,
                'logo_url' => $unit->logoUrl(),
            ],
            'relationships' => [
                'parent' => [
                    'data' => $unit->parent_id ? ['type' => 'organization-units', 'id' => (string) $unit->parent_id] : null,
                ],
                'country' => [
                    'data' => $unit->country_id ? ['type' => 'countries', 'id' => (string) $unit->country_id] : null,
                ],
                'province' => [
                    'data' => $unit->province_id ? ['type' => 'provinces', 'id' => (string) $unit->province_id] : null,
                ],
                'city' => [
                    'data' => $unit->city_id ? ['type' => 'cities', 'id' => (string) $unit->city_id] : null,
                ],
                'outlet' => [
                    'data' => $unit->outlet_id ? ['type' => 'outlets', 'id' => (string) $unit->outlet_id] : null,
                ],
            ],
        ];

        if ($meta !== []) {
            $resource['meta'] = $meta;
        }

        return $resource;
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $units): array
    {
        $result = [];

        foreach ($units as $unit) {
            $result[] = self::resource($unit);
        }

        return $result;
    }
}
