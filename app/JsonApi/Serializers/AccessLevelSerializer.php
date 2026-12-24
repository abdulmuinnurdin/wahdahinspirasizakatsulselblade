<?php

namespace App\JsonApi\Serializers;

use App\Models\AccessLevel\AccessLevel;

/** Mengubah Access Level menjadi resource JSON:API bertipe `access-levels`. */
final class AccessLevelSerializer
{
    public static function resource(AccessLevel $accessLevel): array
    {
        return [
            'type' => 'access-levels',
            'id' => (string) $accessLevel->getKey(),
            'attributes' => [
                'code' => $accessLevel->code,
                'name' => $accessLevel->name,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $accessLevels): array
    {
        $result = [];

        foreach ($accessLevels as $accessLevel) {
            $result[] = self::resource($accessLevel);
        }

        return $result;
    }
}
