<?php

namespace App\Http\Services;

use App\Models\AccessLevel\AccessLevel;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Scope Resolver (PRD fitur 03 FR-AUTH-01): menghasilkan daftar organization_unit_id
 * yang diizinkan untuk satu user, dari UNION seluruh `user_accesses` valid (BR-ACC-01/02,
 * lolos BR-ACC-08/09), memakai closure table untuk COUNTRY/PROVINCE/LOCAL (BR-ACC-05–07).
 *
 * Satu-satunya mekanisme scoping Organization Unit di proyek ini — role (spatie) tetap
 * global, tidak membawa scope (lihat docs/prd/feature/03-master-access-rbac.md BR-RBAC-03).
 *
 * Hasil resolusi di-cache per user (docs/prd/feature/19-scope-cascade-filtering-amil-user-backlog.md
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
     * Privilege-escalation guard (PEND dicatat di docs/prd/feature/03-master-access-rbac.md):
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

    /**
     * Filter listing Amil (docs/prd/feature/19 BR-SCP-01/03): viewer ALL melihat semua; selain
     * itu Amil tampil kalau minimal SATU assignment aktifnya berada di unit dalam scope
     * viewer, ATAU User terhubungnya punya UserAccess valid di unit dalam scope (supaya Amil
     * yang baru dibuat dengan access scope tapi belum punya assignment tidak "hilang" dari
     * admin pembuatnya).
     *
     * @param  Builder<Amil>  $query
     * @return Builder<Amil>
     */
    public function scopeAmilQuery(Builder $query, User $viewer): Builder
    {
        $scope = $this->resolveScope($viewer);

        if ($scope['all']) {
            return $query;
        }

        $unitIds = $scope['unit_ids'];

        return $query->where(function (Builder $query) use ($unitIds) {
            $query->whereHas('assignments', fn (Builder $q) => $this->whereActiveAssignmentIn($q, $unitIds))
                ->orWhereHas('user.userAccesses', fn (Builder $q) => $this->whereValidAccessIn($q, $unitIds));
        });
    }

    public function canAccessAmil(User $viewer, Amil $amil): bool
    {
        if ($this->hasAllScope($viewer)) {
            return true;
        }

        return $this->scopeAmilQuery(Amil::query()->whereKey($amil->getKey()), $viewer)->exists();
    }

    /**
     * Filter listing User (docs/prd/feature/19 BR-SCP-02/03): viewer ALL melihat semua; selain
     * itu target tampil kalau punya UserAccess valid di unit dalam scope viewer, ATAU
     * profil Amil-nya punya assignment aktif di unit dalam scope. User tanpa UserAccess
     * (dan bukan Amil ber-assignment) hanya terlihat oleh viewer ALL.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeUserQuery(Builder $query, User $viewer): Builder
    {
        $scope = $this->resolveScope($viewer);

        if ($scope['all']) {
            return $query;
        }

        $unitIds = $scope['unit_ids'];

        return $query->where(function (Builder $query) use ($unitIds) {
            $query->whereHas('userAccesses', fn (Builder $q) => $this->whereValidAccessIn($q, $unitIds))
                ->orWhereHas('amil.assignments', fn (Builder $q) => $this->whereActiveAssignmentIn($q, $unitIds));
        });
    }

    public function canAccessUser(User $viewer, User $target): bool
    {
        if ($this->hasAllScope($viewer)) {
            return true;
        }

        return $this->scopeUserQuery(User::query()->whereKey($target->getKey()), $viewer)->exists();
    }

    /**
     * Filter listing Absensi (audit HR scope): viewer ALL melihat semua; selain itu absensi
     * tampil kalau assignment-nya berada di unit dalam scope viewer, ATAU milik Amil viewer
     * sendiri (Amil self-service tetap melihat absensinya walau tanpa UserAccess).
     *
     * @param  Builder<AmilAttendance>  $query
     * @return Builder<AmilAttendance>
     */
    public function scopeAttendanceQuery(Builder $query, User $viewer): Builder
    {
        $scope = $this->resolveScope($viewer);

        if ($scope['all']) {
            return $query;
        }

        $unitIds = $scope['unit_ids'];

        return $query->whereHas('amilAssignment', fn (Builder $q) => $q->where(function (Builder $q) use ($unitIds, $viewer) {
            $q->whereIn('amil_assignments.organization_unit_id', $unitIds)
                ->orWhereHas('organizationMember.amil', fn (Builder $q) => $q->where('amils.user_id', $viewer->id));
        }));
    }

    /** Assignment dalam scope viewer, atau milik Amil viewer sendiri. */
    public function canAccessAssignment(User $viewer, AmilAssignment $assignment): bool
    {
        if ($assignment->organizationMember?->amil?->user_id === $viewer->id) {
            return true;
        }

        return $this->hasAllScope($viewer)
            || $this->canAccessUnit($viewer, (int) $assignment->organization_unit_id);
    }

    /**
     * Filter listing Cuti (audit HR scope): mengikuti scope Amil pemohon (scopeAmilQuery),
     * ditambah pengajuan milik Amil viewer sendiri.
     *
     * @param  Builder<LeaveRequest>  $query
     * @return Builder<LeaveRequest>
     */
    public function scopeLeaveRequestQuery(Builder $query, User $viewer): Builder
    {
        if ($this->hasAllScope($viewer)) {
            return $query;
        }

        return $query->whereHas('amil', fn (Builder $q) => $q->where(function (Builder $q) use ($viewer) {
            $this->scopeAmilQuery($q, $viewer)->orWhere('amils.user_id', $viewer->id);
        }));
    }

    /** Amil dalam scope viewer, atau Amil milik viewer sendiri. */
    public function canAccessAmilRecord(User $viewer, Amil $amil): bool
    {
        return $amil->user_id === $viewer->id || $this->canAccessAmil($viewer, $amil);
    }

    /**
     * Target pengelolaan Access (assign role, kelola scope): user dalam scope viewer,
     * ATAU user yang belum punya scope sama sekali (tanpa UserAccess dan tanpa assignment
     * aktif) supaya admin unit bisa memberi akses pertama — scope yang diberikan tetap
     * dibatasi canGrantAccessLevel().
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeAccessManageableUserQuery(Builder $query, User $viewer): Builder
    {
        if ($this->hasAllScope($viewer)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($viewer) {
            $this->scopeUserQuery($query, $viewer)
                ->orWhere(fn (Builder $q) => $q->doesntHave('userAccesses')
                    ->whereDoesntHave('amil.assignments', fn (Builder $q) => $q->where('amil_assignments.status', AmilAssignment::STATUS_ACTIVE)));
        });
    }

    public function canManageAccessOf(User $viewer, User $target): bool
    {
        if ($this->hasAllScope($viewer)) {
            return true;
        }

        return $this->scopeAccessManageableUserQuery(User::query()->whereKey($target->getKey()), $viewer)->exists();
    }

    /**
     * Kolom dikualifikasi nama tabel: Amil::assignments() adalah hasManyThrough
     * (lewat organization_members) — tanpa prefix, kolom `status` ambigu.
     *
     * @param  list<int>  $unitIds
     */
    private function whereActiveAssignmentIn(Builder $query, array $unitIds): Builder
    {
        return $query->where('amil_assignments.status', AmilAssignment::STATUS_ACTIVE)
            ->whereIn('amil_assignments.organization_unit_id', $unitIds);
    }

    /**
     * Padanan SQL UserAccess::isCurrentlyValid() (BR-ACC-08/09).
     *
     * @param  list<int>  $unitIds
     */
    private function whereValidAccessIn(Builder $query, array $unitIds): Builder
    {
        $now = now();

        return $query->where('user_accesses.is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('user_accesses.starts_at')->orWhere('user_accesses.starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('user_accesses.ends_at')->orWhere('user_accesses.ends_at', '>=', $now))
            ->whereIn('user_accesses.organization_unit_id', $unitIds);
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

    /**
     * Scope unit milik user, dari cache atau dihitung ulang dari `user_accesses`.
     *
     * @return array{all: bool, unit_ids: list<int>}
     */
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
     * Menghitung unit yang boleh diakses: level ALL berarti semua unit, selain itu unit yang
     * diberikan beserta seluruh turunannya.
     *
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
