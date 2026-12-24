<?php

namespace App\JsonApi\Serializers;

use App\Models\Occupation\Occupation;

/** Mengubah pekerjaan menjadi resource JSON:API bertipe `occupations`. */
final class OccupationSerializer
{
    /** Bentuk JSON:API satu pekerjaan. */
    public static function resource(Occupation $occupation): array
    {
        return [
            'type' => 'occupations',
            'id' => (string) $occupation->getKey(),
            'attributes' => [
                'name' => $occupation->name,
                'is_entrepreneur' => $occupation->is_entrepreneur,
                'is_active' => $occupation->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $occupations): array
    {
        $result = [];

        foreach ($occupations as $occupation) {
            $result[] = self::resource($occupation);
        }

        return $result;
    }
}
