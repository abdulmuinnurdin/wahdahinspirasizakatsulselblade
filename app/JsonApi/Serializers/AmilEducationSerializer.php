<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilEducation\AmilEducation;

final class AmilEducationSerializer
{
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
