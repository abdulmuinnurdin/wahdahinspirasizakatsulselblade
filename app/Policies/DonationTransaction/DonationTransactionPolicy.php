<?php

namespace App\Policies\DonationTransaction;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\User;

/**
 * Dua lapis (msd-laravel-authorization §4): permission umum DAN scoping unit pemilik
 * transaksi (.prd/feature/22-penghimpunan-transaksi.md BR-PHM-01). Sengaja TIDAK ada
 * ability update/delete: transaksi tidak pernah diedit atau dihapus (ADR 0003).
 */
class DonationTransactionPolicy
{
    private const GUARD = 'web';

    public function __construct(private OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('donation-transaction.view', self::GUARD);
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
