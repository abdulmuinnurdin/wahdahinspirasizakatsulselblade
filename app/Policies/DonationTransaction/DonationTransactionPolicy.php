<?php

namespace App\Policies\DonationTransaction;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping unit pemilik
 * transaksi (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-01). Sengaja TIDAK ada
 * ability update/delete: transaksi tidak pernah diedit atau dihapus (ADR 0003).
 */
class DonationTransactionPolicy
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
        return $user->checkPermissionTo('donation-transaction.view', self::GUARD);
    }

    /**
     * Export Excel List/History transaksi (docs/prd/feature/22-penghimpunan-transaksi.md §15 CR-E-02).
     * Isi file tetap dibatasi scope unit lewat DonationTransactionService::filteredQuery().
     * checkPermissionTo: dipakai juga untuk menampilkan tombol di halaman.
     */
    public function export(User $user): bool
    {
        return $this->viewAny($user)
            && $user->checkPermissionTo('donation-transaction.export', self::GUARD);
    }

    public function view(User $user, DonationTransaction $transaction): bool
    {
        return $user->hasPermissionTo('donation-transaction.view', self::GUARD)
            && $this->accessService->canAccessUnit($user, $transaction->organization_unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('donation-transaction.create', self::GUARD);
    }

    /**
     * Pengajuan Batal (BR-PHM-26): pencatat transaksi itu (yang masih punya permission create)
     * atau pemegang `donation-transaction.cancel-request`, keduanya wajib punya akses ke unit
     * pemilik. Syarat status (hanya `success`) dicek di service di bawah lock baris.
     *
     * checkPermissionTo() (bukan hasPermissionTo()) supaya permission yang belum di-seed
     * dianggap tidak dimiliki, bukan exception.
     */
    public function requestCancel(User $user, DonationTransaction $transaction): bool
    {
        if (! $this->accessService->canAccessUnit($user, $transaction->organization_unit_id)) {
            return false;
        }

        if ($user->checkPermissionTo('donation-transaction.cancel-request', self::GUARD)) {
            return true;
        }

        return (int) $transaction->recorded_by === (int) $user->id
            && $user->checkPermissionTo('donation-transaction.create', self::GUARD);
    }

    /**
     * Keputusan Pengajuan Batal (BR-PHM-27): pemegang `donation-transaction.cancel-decide` di
     * unit pemilik atau unit di atasnya (= unit pemilik dalam scope user). Larangan memutuskan
     * pengajuan sendiri dicek di service, di bawah lock baris.
     */
    public function decideCancel(User $user, DonationTransaction $transaction): bool
    {
        return $user->checkPermissionTo('donation-transaction.cancel-decide', self::GUARD)
            && $this->accessService->canAccessUnit($user, $transaction->organization_unit_id);
    }

    /** Antrean Pengajuan Batal terbuka (FR-PHM-09), isinya di-scope per unit di service. */
    public function viewAnyCancellation(User $user): bool
    {
        return $user->checkPermissionTo('donation-transaction.cancel-decide', self::GUARD);
    }

    /**
     * Bukti transfer (BR-PHM-22) hanya dilampirkan oleh pencatat transaksi itu sendiri,
     * yang masih punya permission create dan akses ke unit pemilik.
     */
    public function attachProof(User $user, DonationTransaction $transaction): bool
    {
        return $user->hasPermissionTo('donation-transaction.create', self::GUARD)
            && (int) $transaction->recorded_by === (int) $user->id
            && $this->accessService->canAccessUnit($user, $transaction->organization_unit_id);
    }

    /**
     * Akses halaman/endpoint Verifikasi Keuangan (FR-PHM-09). checkPermissionTo (bukan
     * hasPermissionTo) karena ability ini juga dicek sidebar di setiap halaman: permission
     * yang belum di-seed cukup berarti "tidak berhak", bukan 500.
     */
    public function verifyAny(User $user): bool
    {
        return $user->checkPermissionTo('donation-transaction.verify', self::GUARD);
    }

    /**
     * BR-PHM-25: pemegang permission verifikasi di unit pemilik atau unit di atasnya (scope
     * user mencakup unit pemilik), dan bukan pencatat transaksi itu sendiri. Status (bukan
     * `cancelled`, belum terverifikasi) dicek di DonationTransactionVerificationService.
     */
    public function verify(User $user, DonationTransaction $transaction): bool
    {
        return $this->verifyAny($user)
            && (int) $transaction->recorded_by !== (int) $user->id
            && $this->accessService->canAccessUnit($user, $transaction->organization_unit_id);
    }
}
