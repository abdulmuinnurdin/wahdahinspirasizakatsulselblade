<?php

namespace App\JsonApi\Serializers;

use App\Models\DistributionType\DistributionType;

/** Mengubah jenis penyaluran menjadi resource JSON:API bertipe `distribution-types`. */
final class DistributionTypeSerializer
{
    public static function resource(DistributionType $distributionType): array
    {
        return [
            'type' => 'distribution-types',
            'id' => (string) $distributionType->getKey(),
            'attributes' => [
                'name' => $distributionType->name,
                'is_active' => $distributionType->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $distributionTypes): array
    {
        $result = [];

        foreach ($distributionTypes as $distributionType) {
            $result[] = self::resource($distributionType);
        }

        return $result;
    }
}
