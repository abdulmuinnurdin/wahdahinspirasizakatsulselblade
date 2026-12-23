<?php

namespace App\Policies\ProgramCluster;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class ProgramClusterPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('program-cluster.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('program-cluster.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('program-cluster.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('program-cluster.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('program-cluster.manage', self::GUARD);
    }
}
