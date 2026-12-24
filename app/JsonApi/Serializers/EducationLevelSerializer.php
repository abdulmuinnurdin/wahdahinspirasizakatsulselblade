<?php

namespace App\JsonApi\Serializers;

use App\Models\EducationLevel\EducationLevel;

/** Mengubah tingkat pendidikan menjadi resource JSON:API bertipe `education-levels`. */
final class EducationLevelSerializer
{
    /** Bentuk JSON:API satu tingkat pendidikan. */
    public static function resource(EducationLevel $educationLevel): array
    {
        return [
            'type' => 'education-levels',
            'id' => (string) $educationLevel->getKey(),
            'attributes' => [
                'code' => $educationLevel->code,
                'name' => $educationLevel->name,
                'sort_order' => $educationLevel->sort_order,
                'is_active' => $educationLevel->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $educationLevels): array
    {
        $result = [];

        foreach ($educationLevels as $educationLevel) {
            $result[] = self::resource($educationLevel);
        }

        return $result;
    }
}
