<?php

namespace App\Http\Services;

use App\Models\AccessLevel\AccessLevel;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Scope Resolver (PRD fitur 03 FR-AUTH-01): menghasilkan daftar organization_unit_id
 * yang diizinkan untuk satu user, dari UNION seluruh `user_accesses` valid (BR-ACC-01/02,
 * lolos BR-ACC-08/09), memakai closure table untuk COUNTRY/PROVINCE/LOCAL (BR-ACC-05–07).
 *
 * Satu-satunya mekanisme scoping Organization Unit di proyek ini — role (spatie) tetap
 * global, tidak membawa scope (lihat .prd/feature/03-master-access-rbac.md BR-RBAC-03).
 */
class OrganizationUnitAccessService
{
    /** @return Collection<int, int> */
    public function accessibleUnitIds(User $user): Collection
    {
        $validAccesses = $user->userAccesses()
            ->with('accessLevel')
            ->get()
            ->filter(fn ($access) => $access->isCurrentlyValid());

        if ($validAccesses->isEmpty()) {
            return collect();
        }

        if ($validAccesses->contains(fn ($access) => $access->accessLevel->code === AccessLevel::ALL)) {
            return OrganizationUnit::query()->pluck('id');
        }

        $scopedUnitIds = $validAccesses->pluck('organization_unit_id')->filter()->unique();

        if ($scopedUnitIds->isEmpty()) {
            return collect();
        }

        return OrganizationUnitClosure::query()
            ->whereIn('ancestor_id', $scopedUnitIds)
            ->pluck('descendant_id')
            ->unique()
            ->values();
    }

    public function canAccessUnit(User $user, int $organizationUnitId): bool
    {
        return $this->accessibleUnitIds($user)->contains($organizationUnitId);
    }

    /** Scope ALL valid milik $user sendiri (dipakai privilege-escalation guard di bawah). */
    public function hasAllScope(User $user): bool
    {
        return $user->userAccesses()
            ->with('accessLevel')
            ->get()
            ->filter(fn ($access) => $access->isCurrentlyValid())
            ->contains(fn ($access) => $access->accessLevel->code === AccessLevel::ALL);
    }

    /**
     * Privilege-escalation guard (PEND dicatat di .prd/feature/03-master-access-rbac.md):
     * $grantor hanya boleh memberi access scope ke user lain sebatas scope yang dia
     * sendiri miliki — tidak boleh grant ALL kalau dirinya bukan ALL, dan tidak boleh
     * grant unit yang berada di luar accessibleUnitIds() miliknya sendiri.
     */
    public function canGrantAccessLevel(User $grantor, int $accessLevelId, ?int $organizationUnitId): bool
    {
        if ($this->hasAllScope($grantor)) {
            return true;
        }

        $accessLevel = AccessLevel::query()->find($accessLevelId);

        if ($accessLevel === null) {
            return false;
        }

        if ($accessLevel->code === AccessLevel::ALL) {
            return false;
        }

        if ($organizationUnitId === null) {
            return false;
        }

        return $this->accessibleUnitIds($grantor)->contains($organizationUnitId);
    }
}
