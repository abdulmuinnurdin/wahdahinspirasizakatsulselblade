<?php

namespace App\JsonApi\Serializers;

use App\Models\User;

/** Mengubah user menjadi resource JSON:API bertipe `users`. */
final class UserSerializer
{
    /** Bentuk JSON:API satu user. $meta dipakai antara lain untuk token hasil login. */
    public static function resource(User $user, array $meta = []): array
    {
        $resource = [
            'type' => 'users',
            'id' => (string) $user->getKey(),
            'attributes' => [
                'name' => $user->name,
                'email' => $user->email,
                'two_factor_enabled' => $user->hasTwoFactorEnabled(),
                'roles' => $user->relationLoaded('roles') ? $user->roles->pluck('name')->values()->all() : [],
                'access_scope_codes' => $user->relationLoaded('userAccesses')
                    ? $user->userAccesses
                        ->map(fn ($userAccess) => $userAccess->relationLoaded('accessLevel') ? $userAccess->accessLevel?->code : null)
                        ->filter()
                        ->values()
                        ->all()
                    : [],
            ],
        ];

        if ($meta !== []) {
            $resource['meta'] = $meta;
        }

        return $resource;
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $users): array
    {
        $result = [];

        foreach ($users as $user) {
            $result[] = self::resource($user);
        }

        return $result;
    }
}
