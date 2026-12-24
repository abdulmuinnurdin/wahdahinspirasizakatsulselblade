<?php

namespace App\Policies\Mustahik;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping wilayah
 * (BR-MHK-09) — scope dihitung dari Organization Unit bertipe outlet yang
 * `outlet_id`-nya sama dengan `mustahik.outlet_id`, lewat OrganizationUnitAccessService
 * (closure table), persis pola DonaturPolicy.
 */
class MustahikPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('mustahik.view', self::GUARD);
    }

    public function view(User $user, Mustahik $mustahik): bool
    {
        return $user->hasPermissionTo('mustahik.view', self::GUARD)
            && $this->canAccessOutlet($user, $mustahik->outlet_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('mustahik.create', self::GUARD);
    }

    /**
     * Dipanggil manual dari MustahikService::create() (bukan via $this->authorize(), karena
     * belum ada instance Mustahik) — cegah user membuat Mustahik di outlet luar scope-nya
     * sendiri walau permission `mustahik.create` umum sudah lolos.
     */
    public function canCreateForOutlet(User $user, int $outletId): bool
    {
        return $this->canAccessOutlet($user, $outletId);
    }

    public function update(User $user, Mustahik $mustahik): bool
    {
        return $user->hasPermissionTo('mustahik.update', self::GUARD)
            && $this->canAccessOutlet($user, $mustahik->outlet_id);
    }

    /** Transisi status (BR-MHK-13) dibatasi ke permission manage. */
    public function manage(User $user, Mustahik $mustahik): bool
    {
        return $user->hasPermissionTo('mustahik.manage', self::GUARD)
            && $this->canAccessOutlet($user, $mustahik->outlet_id);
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
