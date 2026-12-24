<?php

namespace App\Policies\Donatur;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Donatur\Donatur;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping wilayah
 * (BR-DNT-13) — scope dihitung dari Organization Unit bertipe outlet yang
 * `outlet_id`-nya sama dengan `donatur.outlet_id`, lalu dicek lewat
 * OrganizationUnitAccessService (closure table, sama dengan modul Organization).
 */
class DonaturPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('donatur.view', self::GUARD);
    }

    public function view(User $user, Donatur $donatur): bool
    {
        return $user->hasPermissionTo('donatur.view', self::GUARD)
            && $this->canAccessOutlet($user, $donatur->outlet_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('donatur.create', self::GUARD);
    }

    /**
     * Dipanggil manual dari DonaturService::create() (bukan via $this->authorize(), karena
     * belum ada instance Donatur) — cegah user membuat Donatur di outlet luar scope-nya
     * sendiri walau permission `donatur.create` umum sudah lolos.
     */
    public function canCreateForOutlet(User $user, int $outletId): bool
    {
        return $this->canAccessOutlet($user, $outletId);
    }

    public function update(User $user, Donatur $donatur): bool
    {
        return $user->hasPermissionTo('donatur.update', self::GUARD)
            && $this->canAccessOutlet($user, $donatur->outlet_id);
    }

    /** Transisi status (BR-DNT-14) & manage lain — dibatasi ke permission manage. */
    public function manage(User $user, Donatur $donatur): bool
    {
        return $user->hasPermissionTo('donatur.manage', self::GUARD)
            && $this->canAccessOutlet($user, $donatur->outlet_id);
    }

    /** Mengecek scope lewat Organization Unit yang mewakili Gerai. Gerai tanpa unit selalu ditolak. */
    private function canAccessOutlet(User $user, int $outletId): bool
    {
        $organizationUnitId = OrganizationUnit::query()
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->where('outlet_id', $outletId)
            ->value('id');

        if ($organizationUnitId === null) {
            return false;
        }

        return $this->accessService->canAccessUnit($user, $organizationUnitId);
    }
}
