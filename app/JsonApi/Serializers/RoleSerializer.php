<?php

namespace App\JsonApi\Serializers;

use Spatie\Permission\Models\Role;

/** Mengubah role menjadi resource JSON:API bertipe `roles`. */
final class RoleSerializer
{
    /** Bentuk JSON:API satu role. Daftar permission hanya ikut kalau relasinya di-eager-load. */
    public static function resource(Role $role): array
    {
        $attributes = [
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'permissions_count' => $role->relationLoaded('permissions')
                ? $role->permissions->count()
                : ($role->permissions_count ?? null),
        ];

        if ($role->relationLoaded('permissions')) {
            $attributes['permissions'] = $role->permissions->pluck('name')->values()->all();
        }

        return [
            'type' => 'roles',
            'id' => (string) $role->getKey(),
            'attributes' => $attributes,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $roles): array
    {
        $result = [];

        foreach ($roles as $role) {
            $result[] = self::resource($role);
        }

        return $result;
    }
}
