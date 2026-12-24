<?php

namespace App\JsonApi\Serializers;

use App\Models\BusinessField\BusinessField;

/** Mengubah bidang usaha menjadi resource JSON:API bertipe `business-fields`. */
final class BusinessFieldSerializer
{
    public static function resource(BusinessField $businessField): array
    {
        return [
            'type' => 'business-fields',
            'id' => (string) $businessField->getKey(),
            'attributes' => [
                'name' => $businessField->name,
                'is_active' => $businessField->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $businessFields): array
    {
        $result = [];

        foreach ($businessFields as $businessField) {
            $result[] = self::resource($businessField);
        }

        return $result;
    }
}
