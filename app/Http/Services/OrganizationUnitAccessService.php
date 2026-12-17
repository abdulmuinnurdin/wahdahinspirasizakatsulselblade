<?php

namespace App\Http\Services;

use App\Models\AccessLevel\AccessLevel;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Scope Resolver (PRD fitur 03 FR-AUTH-01): menghasilkan daftar organization_unit_id
 * yang diizinkan untuk satu user, dari UNION seluruh `user_accesses` valid (BR-ACC-01/02,
 * lolos BR-ACC-08/09), memakai closure table untuk COUNTRY/PROVINCE/LOCAL (BR-ACC-05–07).
 *
 * Satu-satunya mekanisme scoping Organization Unit di proyek ini — role (spatie) tetap
 * global, tidak membawa scope (lihat .prd/feature/03-master-access-rbac.md BR-RBAC-03).
 *
 * Hasil resolusi di-cache per user (.prd/feature/19-scope-cascade-filtering-amil-user-backlog.md
 * BR-SCP-06, skill msd-laravel-caching): store default `database` tidak mendukung
 * Cache::tags(), jadi dipakai key eksplisit per user + versioned key global:
 * - perubahan `user_accesses` milik satu user  -> forgetScopeCache($userId)
 * - perubahan struktur hierarki/access level     -> bumpScopeCacheVersion() (tidak mungkin
 *   forget semua user satu-satu, key versi lama jadi orphan dan hilang saat TTL habis).
 */
class OrganizationUnitAccessService
{
    public const CACHE_VERSION_KEY = 'access:accessible-units:version';

    /** @return Collection<int, int> */
    public function accessibleUnitIds(User $user): Collection
    {
        return collect($this->resolveScope($user)['unit_ids']);
    }

    public function canAccessUnit(User $user, int $organizationUnitId): bool
    {
        return $this->accessibleUnitIds($user)->contains($organizationUnitId);
    }

    /** Scope ALL valid milik $user sendiri (dipakai privilege-escalation guard & filter listing). */
    public function hasAllScope(User $user): bool
    {
        return $this->resolveScope($user)['all'];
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

    public static function scopeCacheKey(int $userId): string
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 0);

        return "access:accessible-units:v{$version}:user:{$userId}";
    }

    /** Dipanggil saat `user_accesses` milik $userId berubah (lihat UserAccess::booted()). */
    public static function forgetScopeCache(int $userId): void
    {
        DB::afterCommit(fn () => Cache::forget(self::scopeCacheKey($userId)));
    }

    /**
     * Dipanggil saat struktur organization_units/organization_unit_closures/access_levels
     * berubah — semua cache scope user jadi tidak valid sekaligus.
     *
     * Cache::add() dulu karena DatabaseStore::increment() mengembalikan false (tidak
     * membuat key) kalau key versi belum pernah ada.
     */
    public static function bumpScopeCacheVersion(): void
    {
        DB::afterCommit(function () {
            Cache::add(self::CACHE_VERSION_KEY, 0);
            Cache::increment(self::CACHE_VERSION_KEY);
        });
    }

    /** @return array{all: bool, unit_ids: list<int>} */
    private function resolveScope(User $user): array
    {
        $key = self::scopeCacheKey($user->id);
        $cached = Cache::get($key);

        if (is_array($cached) && array_key_exists('all', $cached) && array_key_exists('unit_ids', $cached)) {
            return $cached;
        }

        $accesses = $user->userAccesses()->with('accessLevel')->get();
        $scope = $this->computeScope($accesses);

        Cache::put($key, $scope, $this->ttlFor($accesses));

        return $scope;
    }

    /**
     * @param  Collection<int, UserAccess>  $accesses
     * @return array{all: bool, unit_ids: list<int>}
     */
    private function computeScope(Collection $accesses): array
    {
        $validAccesses = $accesses->filter(fn ($access) => $access->isCurrentlyValid());

        if ($validAccesses->isEmpty()) {
            return ['all' => false, 'unit_ids' => []];
        }

        if ($validAccesses->contains(fn ($access) => $access->accessLevel?->code === AccessLevel::ALL)) {
            return ['all' => true, 'unit_ids' => OrganizationUnit::query()->pluck('id')->map(fn ($id) => (int) $id)->all()];
        }

        $scopedUnitIds = $validAccesses->pluck('organization_unit_id')->filter()->unique();

        if ($scopedUnitIds->isEmpty()) {
            return ['all' => false, 'unit_ids' => []];
        }

        return [
            'all' => false,
            'unit_ids' => OrganizationUnitClosure::query()
                ->whereIn('ancestor_id', $scopedUnitIds)
                ->pluck('descendant_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
        ];
    }

    /**
     * TTL dari config, dipotong sampai batas starts_at/ends_at terdekat di masa depan
     * milik user — validitas access berubah seiring waktu tanpa ada write ke DB, jadi
     * tidak bisa di-invalidasi lewat event.
     *
     * @param  Collection<int, UserAccess>  $accesses
     */
    private function ttlFor(Collection $accesses): int
    {
        $ttl = (int) config('cache-ttl.access_scope');
        $now = now();

        $nextBoundary = $accesses
            ->flatMap(fn ($access) => [$access->starts_at, $access->ends_at])
            ->filter(fn ($moment) => $moment instanceof CarbonInterface && $moment->isAfter($now))
            ->min();

        if ($nextBoundary !== null) {
            // +1 detik: entry baru kedaluwarsa SETELAH batas lewat, bukan tepat di detik batas.
            $ttl = min($ttl, (int) ceil($now->diffInSeconds($nextBoundary, true)) + 1);
        }

        return max(1, $ttl);
    }
}
