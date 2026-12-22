<?php

namespace App\Policies\PickupSchedule;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping unit pemilik
 * Pundi/Kotak jadwal (.prd/feature/22-penghimpunan-transaksi.md BR-PHM-01, FR-PHM-12).
 * `assign` = bagi tugas, ganti petugas, jadwal manual, ubah tanggal (FR-PHM-05).
 * `record` / `record-on-behalf` (catat hasil) diatur ticket 10.
 */
class PickupSchedulePolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('pickup-schedule.view', self::GUARD);
    }

    public function view(User $user, PickupSchedule $schedule): bool
    {
        return $user->hasPermissionTo('pickup-schedule.view', self::GUARD)
            && $this->inScope($user, $schedule);
    }

    /** Aksi tanpa jadwal tertentu: jadwal manual, bagi tugas massal, lookup petugas/Pundi-Kotak. */
    public function assignAny(User $user): bool
    {
        return $user->hasPermissionTo('pickup-schedule.assign', self::GUARD);
    }

    public function assign(User $user, PickupSchedule $schedule): bool
    {
        return $user->hasPermissionTo('pickup-schedule.assign', self::GUARD)
            && $this->inScope($user, $schedule);
    }

    private function inScope(User $user, PickupSchedule $schedule): bool
    {
        $container = $schedule->ziscoContainer;

        return $container !== null && $this->accessService->canAccessUnit($user, $container->organization_unit_id);
    }
}
