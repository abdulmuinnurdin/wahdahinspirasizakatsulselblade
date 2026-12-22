<?php

namespace App\Policies\Occupation;

use App\Models\User;

/**
 * Master data global — cukup permission, tanpa scope. `create` juga dipakai untuk
 * inline-add dari form Donatur (FR-DNT-10), jadi permission ini harus dimiliki siapa
 * pun yang boleh mengisi Pekerjaan Donatur (bukan hanya admin Master Data).
 */
class OccupationPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('occupation.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('occupation.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('occupation.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('occupation.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('occupation.manage', self::GUARD);
    }
}
