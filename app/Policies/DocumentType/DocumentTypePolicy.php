<?php

namespace App\Policies\DocumentType;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class DocumentTypePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('document-type.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('document-type.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('document-type.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('document-type.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('document-type.manage', self::GUARD);
    }
}
