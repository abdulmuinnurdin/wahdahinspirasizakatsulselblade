<?php

namespace App\JsonApi\Serializers;

use App\Models\FundSource\FundSource;

/** Mengubah sumber dana menjadi resource JSON:API bertipe `fund-sources`. */
final class FundSourceSerializer
{
    public static function resource(FundSource $fundSource): array
    {
        return [
            'type' => 'fund-sources',
            'id' => (string) $fundSource->getKey(),
            'attributes' => [
                'name' => $fundSource->name,
                'is_active' => $fundSource->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $fundSources): array
    {
        $result = [];

        foreach ($fundSources as $fundSource) {
            $result[] = self::resource($fundSource);
        }

        return $result;
    }
}
