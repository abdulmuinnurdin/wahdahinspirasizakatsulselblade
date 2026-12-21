<?php

namespace App\JsonApi\Serializers;

use App\Models\DonaturCategory\DonaturCategory;

final class DonaturCategorySerializer
{
    public static function resource(DonaturCategory $donaturCategory): array
    {
        return [
            'type' => 'donatur-categories',
            'id' => (string) $donaturCategory->getKey(),
            'attributes' => [
                'name' => $donaturCategory->name,
                'is_active' => $donaturCategory->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $donaturCategories): array
    {
        $result = [];

        foreach ($donaturCategories as $donaturCategory) {
            $result[] = self::resource($donaturCategory);
        }

        return $result;
    }
}
