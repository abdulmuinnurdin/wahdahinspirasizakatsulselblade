<?php

namespace App\Policies\ZiscoContainer;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping unit pemilik
 * Pundi/Kotak (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-01, FR-PHM-12).
 * `manage` = ubah status Ditarik / Hilang-Rusak (BR-PHM-07).
 */
class ZiscoContainerPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    /**
     * checkPermissionTo (bukan hasPermissionTo): dipakai juga untuk menampilkan/menyembunyikan
     * bagian halaman lain (mis. tab di Detail Donatur), jadi permission yang belum di-seed
     * berarti "tidak berhak", bukan exception 500.
     */
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('zisco-container.view', self::GUARD);
    }

    /** Export Excel list Pundi/Kotak (PRD 22 §15 CR-E-01/02); isi tetap dibatasi scope unit. */
    public function export(User $user): bool
    {
        return $this->viewAny($user)
            && $user->checkPermissionTo('donation-transaction.export', self::GUARD);
    }

    public function view(User $user, ZiscoContainer $container): bool
    {
        return $user->hasPermissionTo('zisco-container.view', self::GUARD)
            && $this->accessService->canAccessUnit($user, $container->organization_unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('zisco-container.create', self::GUARD);
    }

    /** Lookup Petugas Langganan dipakai form tambah & ubah. */
    public function pickCollector(User $user): bool
    {
        return $user->hasPermissionTo('zisco-container.create', self::GUARD)
            || $user->hasPermissionTo('zisco-container.update', self::GUARD);
    }

    public function update(User $user, ZiscoContainer $container): bool
    {
        return $user->hasPermissionTo('zisco-container.update', self::GUARD)
            && $this->accessService->canAccessUnit($user, $container->organization_unit_id);
    }

    public function manage(User $user, ZiscoContainer $container): bool
    {
        return $user->hasPermissionTo('zisco-container.manage', self::GUARD)
            && $this->accessService->canAccessUnit($user, $container->organization_unit_id);
    }
}
