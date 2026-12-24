<?php

namespace App\JsonApi\Serializers;

use Spatie\Permission\Models\Permission;

/** Mengubah permission menjadi resource JSON:API bertipe `permissions`. */
final class PermissionSerializer
{
    public static function resource(Permission $permission): array
    {
        return [
            'type' => 'permissions',
            'id' => (string) $permission->getKey(),
            'attributes' => [
                'name' => $permission->name,
                'guard_name' => $permission->guard_name,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $permissions): array
    {
        $result = [];

        foreach ($permissions as $permission) {
            $result[] = self::resource($permission);
        }

        return $result;
    }
}
