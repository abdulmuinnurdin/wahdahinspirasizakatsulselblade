<?php

namespace App\JsonApi\Serializers;

use App\Models\AsnafCategory\AsnafCategory;

/** Mengubah kategori asnaf menjadi resource JSON:API bertipe `asnaf-categories`. */
final class AsnafCategorySerializer
{
    public static function resource(AsnafCategory $asnafCategory): array
    {
        return [
            'type' => 'asnaf-categories',
            'id' => (string) $asnafCategory->getKey(),
            'attributes' => [
                'name' => $asnafCategory->name,
                'is_active' => $asnafCategory->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $asnafCategories): array
    {
        $result = [];

        foreach ($asnafCategories as $asnafCategory) {
            $result[] = self::resource($asnafCategory);
        }

        return $result;
    }
}
