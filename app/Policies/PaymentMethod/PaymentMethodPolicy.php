<?php

namespace App\Policies\PaymentMethod;

use App\Models\User;

/**
 * Master data global (bukan per Organization Unit) — cukup permission, tanpa scope.
 * Guard dipaksa 'web' (lihat skill msd-laravel-authorization §1).
 */
class PaymentMethodPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('payment-method.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('payment-method.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('payment-method.create', self::GUARD);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('payment-method.update', self::GUARD);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('payment-method.manage', self::GUARD);
    }
}
