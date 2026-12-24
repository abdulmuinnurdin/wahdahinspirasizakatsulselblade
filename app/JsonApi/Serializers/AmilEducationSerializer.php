<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilEducation\AmilEducation;

/** Mengubah riwayat pendidikan Amil menjadi resource JSON:API bertipe `amil-educations`. */
final class AmilEducationSerializer
{
    /** Bentuk JSON:API satu riwayat pendidikan Amil. */
    public static function resource(AmilEducation $education): array
    {
        return [
            'type' => 'amil-educations',
            'id' => (string) $education->getKey(),
            'attributes' => [
                'amil_id' => $education->amil_id,
                'education_level_id' => $education->education_level_id,
                'education_level_name' => $education->educationLevel?->name,
                'institution_name' => $education->institution_name,
                'graduation_year' => $education->graduation_year,
            ],
        ];
    }
}
