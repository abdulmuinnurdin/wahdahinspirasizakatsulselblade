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
        return $user->checkPermissionTo('organization.view', self::GUARD);
    }

    public function view(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->hasPermissionTo('organization.view', self::GUARD)
            && $this->accessService->canAccessUnit($user, $organizationUnit->id);
    }

    /**
     * Unit baru belum punya id/scope sendiri, jadi scope dicek terhadap `parent_id` yang
     * diminta, bukan terhadap unit itu sendiri (beda dari view/update/manage). Tanpa ini,
     * user dengan scope sempit (mis. 1 provinsi) bisa membuat child unit di bawah parent
     * milik scope lain (IDOR) — hanya permission generik yang tercek sebelumnya.
     *
     * `parent_id` null (root unit global/country, lihat BR-ORG-12) tidak punya scope induk
     * untuk dicek — permission generik `organization.create` sudah cukup, sama seperti
     * sebelumnya (keputusan siapa boleh bikin root unit ada di level permission, bukan di sini).
     */
    public function create(User $user, ?int $parentId = null): bool
    {
        if (! $user->hasPermissionTo('organization.create', self::GUARD)) {
            return false;
        }

        if ($parentId === null) {
            return true;
        }

        return $this->accessService->canAccessUnit($user, $parentId);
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
