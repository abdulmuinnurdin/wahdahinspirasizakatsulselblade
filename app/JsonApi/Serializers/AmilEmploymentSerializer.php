<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilEmployment\AmilEmployment;
use App\Support\ApiFormat;

/** Mengubah hubungan kerja Amil menjadi resource JSON:API bertipe `amil-employments`. */
final class AmilEmploymentSerializer
{
    /** Bentuk JSON:API satu hubungan kerja Amil. */
    public static function resource(AmilEmployment $employment): array
    {
        return [
            'type' => 'amil-employments',
            'id' => (string) $employment->getKey(),
            'attributes' => [
                'amil_id' => $employment->amil_id,
                'employment_type_id' => $employment->employment_type_id,
                'employment_type_name' => $employment->employmentType?->name,
                'status' => $employment->status,
                'starts_at' => $employment->starts_at?->toDateString(),
                'starts_at_formatted' => ApiFormat::date($employment->starts_at),
                'ends_at' => $employment->ends_at?->toDateString(),
                'ends_at_formatted' => ApiFormat::date($employment->ends_at),
                'contract_number' => $employment->contract_number,
                'notes' => $employment->notes,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $employments): array
    {
        $result = [];

        foreach ($employments as $employment) {
            $result[] = self::resource($employment);
        }

        return $result;
    }
}
