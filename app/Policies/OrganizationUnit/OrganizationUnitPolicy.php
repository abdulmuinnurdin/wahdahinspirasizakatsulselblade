<?php

namespace App\Policies\OrganizationUnit;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;

/**
 * Dua lapis cek (PRD fitur 03 §4 kontrak inti): permission umum (RBAC, global)
 * DAN scope organisasi (dari OrganizationUnitAccessService, satu-satunya sumber
 * scoping). Jangan pernah `return true` tanpa kedua lapis ini (lihat skill
 * msd-laravel-authorization §3).
 */
class OrganizationUnitPolicy
{
    public function __construct(private readonly OrganizationUnitAccessService $accessService) {}

    /**
     * Guard dipaksa 'web' secara eksplisit (bukan default guard) karena middleware
     * `auth:sanctum` mengubah `config('auth.defaults.guard')` jadi 'sanctum' untuk
     * durasi request API (lewat Auth::shouldUse() di dalamnya) — kalau guard tidak
     * dipaksa, spatie mencari permission ber-guard 'sanctum' yang tidak pernah di-seed,
     * dan SELALU menolak walau user sudah diberi permission yang benar. Satu guard
     * bersama ('web') dipakai baik dari halaman Blade admin maupun API, sesuai skill
     * msd-laravel-authorization §1.
     */
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('organization.view', self::GUARD);
    }

    public function view(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->hasPermissionTo('organization.view', self::GUARD)
            && $this->accessService->canAccessUnit($user, $organizationUnit->id);
    }

    /**
     * NOTE: create() belum memeriksa scope terhadap `parent_id` yang diminta (unit baru
     * belum punya id/scope sendiri). Untuk saat ini hanya permission generik yang dicek —
     * validasi "parent_id harus berada dalam scope user" adalah perbaikan lanjutan,
     * dicatat di sini supaya tidak dilupakan, bukan diasumsikan sudah aman.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('organization.create', self::GUARD);
    }

    public function update(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->hasPermissionTo('organization.update', self::GUARD)
            && $this->accessService->canAccessUnit($user, $organizationUnit->id);
    }

    public function manage(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->hasPermissionTo('organization.manage', self::GUARD)
            && $this->accessService->canAccessUnit($user, $organizationUnit->id);
    }
}
