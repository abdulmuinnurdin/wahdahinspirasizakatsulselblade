<?php

namespace App\JsonApi\Serializers;

use App\Models\UserAccess\UserAccess;
use App\Support\ApiFormat;

/** Mengubah access scope user menjadi resource JSON:API bertipe `user-accesses`. */
final class UserAccessSerializer
{
    /** Bentuk JSON:API satu access scope user. */
    public static function resource(UserAccess $userAccess): array
    {
        return [
            'type' => 'user-accesses',
            'id' => (string) $userAccess->getKey(),
            'attributes' => [
                'user_id' => $userAccess->user_id,
                'access_level_id' => $userAccess->access_level_id,
                'access_level_code' => $userAccess->relationLoaded('accessLevel') ? $userAccess->accessLevel?->code : null,
                'organization_unit_id' => $userAccess->organization_unit_id,
                'organization_unit_name' => $userAccess->relationLoaded('organizationUnit') ? $userAccess->organizationUnit?->name : null,
                'starts_at' => $userAccess->starts_at?->toIso8601String(),
                'starts_at_formatted' => ApiFormat::date($userAccess->starts_at),
                'ends_at' => $userAccess->ends_at?->toIso8601String(),
                'ends_at_formatted' => ApiFormat::date($userAccess->ends_at),
                'is_active' => $userAccess->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $userAccesses): array
    {
        $result = [];

        foreach ($userAccesses as $userAccess) {
            $result[] = self::resource($userAccess);
        }

        return $result;
    }
}
