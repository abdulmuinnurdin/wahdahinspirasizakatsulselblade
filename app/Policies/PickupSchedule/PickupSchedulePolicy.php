<?php

namespace App\Policies\PickupSchedule;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping unit pemilik
 * Pundi/Kotak jadwal (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-01, FR-PHM-12).
 * `assign` = bagi tugas, ganti petugas, jadwal manual, ubah tanggal (FR-PHM-05).
 * `record` = catat hasil jadwal yang petugasnya adalah Amil milik user sendiri (tanpa syarat
 * scope: petugas boleh berasal dari unit di bawah unit pemilik, BR-PHM-13). `record-on-behalf`
 * = admin mencatat atas nama petugas, dalam scope unit pemilik (BR-PHM-14), dan juga
 * mencatat koreksi (BR-PHM-28).
 */
class PickupSchedulePolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('pickup-schedule.view', self::GUARD);
    }

    /** Export Excel list Jadwal Penjemputan (PRD 22 §15 CR-E-01/02); isi tetap dibatasi scope unit. */
    public function export(User $user): bool
    {
        return $this->viewAny($user)
            && $user->checkPermissionTo('donation-transaction.export', self::GUARD);
    }

    public function view(User $user, PickupSchedule $schedule): bool
    {
        return $user->hasPermissionTo('pickup-schedule.view', self::GUARD)
            && $this->inScope($user, $schedule);
    }

    /**
     * "Jadwal saya" Android (FR-PHM-11 butir 1): user punya Amil dan permission petugas
     * `pickup-schedule.record`. Tanpa syarat scope unit: datanya dibatasi pada penugasan.
     */
    public function viewAssignedAny(User $user): bool
    {
        return $user->amil?->id !== null
            && $user->checkPermissionTo('pickup-schedule.record', self::GUARD);
    }

    /**
     * Detail jadwal di Android: hanya jadwal yang petugasnya Amil milik user (sama dengan
     * recordsOwn, tetapi juga untuk jadwal yang sudah selesai/ditunda).
     */
    public function viewAssigned(User $user, PickupSchedule $schedule): bool
    {
        return $this->viewAssignedAny($user) && $schedule->amil_id === $user->amil->id;
    }

    /** Aksi tanpa jadwal tertentu: jadwal manual, bagi tugas massal, lookup petugas/Pundi-Kotak. */
    public function assignAny(User $user): bool
    {
        return $user->hasPermissionTo('pickup-schedule.assign', self::GUARD);
    }

    /**
     * Lookup petugas sah: untuk bagi tugas, dan untuk memilih penjemput saat mencatat hasil atas
     * nama petugas pada jadwal yang belum punya petugas (BR-PHM-14).
     */
    public function listCollectors(User $user): bool
    {
        return $user->checkPermissionTo('pickup-schedule.assign', self::GUARD)
            || $user->checkPermissionTo('pickup-schedule.record-on-behalf', self::GUARD);
    }

    public function assign(User $user, PickupSchedule $schedule): bool
    {
        return $user->hasPermissionTo('pickup-schedule.assign', self::GUARD)
            && $this->inScope($user, $schedule);
    }

    /** Catat hasil Penjemputan (BR-PHM-14): petugas jadwal itu sendiri, atau atas nama petugas. */
    public function record(User $user, PickupSchedule $schedule): bool
    {
        return $this->recordsOwn($user, $schedule) || $this->recordsOnBehalf($user, $schedule);
    }

    public function recordsOwn(User $user, PickupSchedule $schedule): bool
    {
        $amilId = $user->amil?->id;

        return $amilId !== null
            && $schedule->amil_id === $amilId
            && $user->checkPermissionTo('pickup-schedule.record', self::GUARD);
    }

    public function recordsOnBehalf(User $user, PickupSchedule $schedule): bool
    {
        return $user->checkPermissionTo('pickup-schedule.record-on-behalf', self::GUARD)
            && $this->inScope($user, $schedule);
    }

    /**
     * "Catat koreksi" (BR-PHM-28): Transaksi Zisco pengganti untuk jadwal yang sudah selesai.
     * Spec tidak menyebut permission khusus; dipakai `pickup-schedule.record-on-behalf` dalam
     * scope unit pemilik (admin unit yang boleh mencatat hasil atas nama petugas), karena
     * koreksi dilakukan dari halaman History Pundi/Kotak di portal, bukan oleh petugas.
     */
    public function correct(User $user, PickupSchedule $schedule): bool
    {
        return $this->recordsOnBehalf($user, $schedule);
    }

    private function inScope(User $user, PickupSchedule $schedule): bool
    {
        $container = $schedule->ziscoContainer;

        return $container !== null && $this->accessService->canAccessUnit($user, $container->organization_unit_id);
    }
}
