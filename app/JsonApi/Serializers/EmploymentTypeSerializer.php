<?php

namespace App\JsonApi\Serializers;

use App\Models\EmploymentType\EmploymentType;

/** Mengubah jenis hubungan kerja menjadi resource JSON:API bertipe `employment-types`. */
final class EmploymentTypeSerializer
{
    /** Bentuk JSON:API satu jenis hubungan kerja. */
    public static function resource(EmploymentType $employmentType): array
    {
        return [
            'type' => 'employment-types',
            'id' => (string) $employmentType->getKey(),
            'attributes' => [
                'code' => $employmentType->code,
                'name' => $employmentType->name,
                'is_active' => $employmentType->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $employmentTypes): array
    {
        $result = [];

        foreach ($employmentTypes as $employmentType) {
            $result[] = self::resource($employmentType);
        }

        return $result;
    }
}
