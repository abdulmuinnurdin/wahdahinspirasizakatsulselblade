<?php

namespace App\Policies\ReceivingAccount;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping unit pemilik
 * rekening (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-01).
 */
class ReceivingAccountPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('receiving-account.view', self::GUARD);
    }

    public function view(User $user, ReceivingAccount $account): bool
    {
        return $user->hasPermissionTo('receiving-account.view', self::GUARD)
            && $this->accessService->canAccessUnit($user, $account->organization_unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('receiving-account.create', self::GUARD);
    }

    public function update(User $user, ReceivingAccount $account): bool
    {
        return $user->hasPermissionTo('receiving-account.update', self::GUARD)
            && $this->accessService->canAccessUnit($user, $account->organization_unit_id);
    }

    public function manage(User $user, ReceivingAccount $account): bool
    {
        return $user->hasPermissionTo('receiving-account.manage', self::GUARD)
            && $this->accessService->canAccessUnit($user, $account->organization_unit_id);
    }
}
