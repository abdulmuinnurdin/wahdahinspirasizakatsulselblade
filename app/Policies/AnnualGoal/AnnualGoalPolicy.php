<?php

namespace App\Policies\AnnualGoal;

use App\Models\User;

/**
 * Goals Tahunan: 1 target nasional per tahun (dikonfirmasi, docs/prd/feature/16-program-management.md
 * §2.1) — bukan per Organization Unit, jadi cukup permission, tanpa scope (konsisten pola
 * ProgramClusterPolicy/ProgramFieldPolicy). Guard dipaksa 'web' (msd-laravel-authorization §1).
 */
class AnnualGoalPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('annual-goal.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('annual-goal.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('annual-goal.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('annual-goal.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('annual-goal.manage', self::GUARD);
    }
}
