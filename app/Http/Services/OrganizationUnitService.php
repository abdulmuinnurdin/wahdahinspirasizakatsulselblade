<?php

namespace App\Http\Services;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Orkestrasi business rules struktur organisasi: validasi hierarki
 * (BR-ORG-02/03/04), pencegahan circular hierarchy (BR-ORG-06), dan
 * pemeliharaan closure table (BR-ORG-07/08) sesuai
 * 00PRD/features/01-master-organization.md.
 */
class OrganizationUnitService
{
    /**
     * @var string
     */
    protected $headerLog = '[OrganizationUnitService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly AuditService $auditService,
        private readonly OrganizationUnitAccessService $accessService,
    ) {}

    /** @var array<string,string> kolom geografi yang wajib terisi per unit_type */
    private const GEOGRAPHY_COLUMN = [
        OrganizationUnit::TYPE_COUNTRY => 'country_id',
        OrganizationUnit::TYPE_PROVINCE => 'province_id',
        OrganizationUnit::TYPE_CITY => 'city_id',
        OrganizationUnit::TYPE_OUTLET => 'outlet_id',
    ];

    /**
     * PEND-ACC-01 (FR-AUTH-01, docs/prd/feature/03-master-access-rbac.md): hasil list WAJIB
     * difilter ke accessibleUnitIds($user) milik user — single-resource (show/update/
     * activate/deactivate) sudah ditangani OrganizationUnitPolicy::canAccessUnit(), tapi
     * collection ini belum sebelum perbaikan ini.
     *
     * @param  array{unit_type?: string|null, parent_id?: int|string|null, is_active?: bool|null}  $filters
     */
    public function list(array $filters, int $size, int $page, User $user): LengthAwarePaginator
    {
        $query = OrganizationUnit::query()
            ->whereIn('id', $this->accessService->accessibleUnitIds($user));

        if (! empty($filters['unit_type'])) {
            $query->where('unit_type', $filters['unit_type']);
        }

        if (array_key_exists('parent_id', $filters) && $filters['parent_id'] !== null) {
            $query->where('parent_id', $filters['parent_id']);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->orderBy('id')->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md
     * BR-CODE-03: basis `parent_id` milik unit ini sendiri, bukan FK geografis — berlaku
     * untuk semua `unit_type` termasuk `global`/root). Null parent = root, sequential polos.
     */
    public function suggestCode(?int $parentId, CodeGeneratorService $codeGenerator): string
    {
        if ($parentId === null) {
            return $codeGenerator->nextSequential(OrganizationUnit::class, ['parent_id' => null]);
        }

        $parent = OrganizationUnit::query()->find($parentId);

        if ($parent === null) {
            return $codeGenerator->nextSequential(OrganizationUnit::class, ['parent_id' => null]);
        }

        $sequence = $codeGenerator->nextSequential(OrganizationUnit::class, ['parent_id' => $parentId]);

        return "{$parent->code}-{$sequence}";
    }

    public function show(OrganizationUnit $unit): OrganizationUnit
    {
        return $unit;
    }

    /**
     * Membuat unit beserta baris closure table-nya, setelah jenis parent, pemetaan wilayah, nama,
     * dan kode divalidasi.
     */
    public function create(array $attributes): OrganizationUnit
    {
        $traceId = TraceId::current();

        $unitType = $attributes['unit_type'];
        $parentId = $attributes['parent_id'] ?? null;
        $parent = $parentId ? OrganizationUnit::query()->find($parentId) : null;

        $this->validateParentType($unitType, $parent);
        $this->validateGeographyMapping($unitType, $attributes);
        $this->assertNameIsUnique($attributes['name']);
        $this->assertCodeIsUnique($attributes['code'] ?? null);

        $unit = TransactionRetry::run(function () use ($attributes, $parentId) {
            $unit = OrganizationUnit::query()->create($attributes);

            $this->attachClosureForNewUnit($unit, $parentId);

            $this->auditService->log('organization.created', $unit, null, $unit->getAttributes());

            return $unit;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'organization_unit_id' => $unit->id, 'unit_type' => $unitType, 'parent_id' => $parentId]
        );

        return $unit;
    }

    /**
     * Mengubah unit. Ganti parent ikut membangun ulang closure subtree dan menolak susunan
     * melingkar. Jenis unit dan pemetaan wilayah tidak bisa diubah.
     */
    public function update(OrganizationUnit $unit, array $attributes): OrganizationUnit
    {
        $traceId = TraceId::current();

        $newParentId = array_key_exists('parent_id', $attributes) ? $attributes['parent_id'] : $unit->parent_id;
        $parentChanged = $newParentId !== $unit->parent_id;

        if ($parentChanged) {
            $parent = $newParentId ? OrganizationUnit::query()->find($newParentId) : null;
            $this->validateParentType($unit->unit_type, $parent);
            $this->assertNoCircular($unit, $newParentId);
        }

        unset($attributes['unit_type'], $attributes['country_id'], $attributes['province_id'], $attributes['city_id'], $attributes['outlet_id']);

        $this->assertNameIsUnique(
            array_key_exists('name', $attributes) ? $attributes['name'] : $unit->name,
            $unit->id,
        );
        $this->assertCodeIsUnique(
            array_key_exists('code', $attributes) ? $attributes['code'] : $unit->code,
            $unit->id,
        );

        TransactionRetry::run(function () use ($unit, $attributes, $newParentId, $parentChanged) {
            $unit->fill($attributes);
            $changes = $unit->getDirty();

            if ($parentChanged) {
                $this->reparent($unit, $newParentId);
            }

            $old = array_intersect_key($unit->getOriginal(), $changes);
            $unit->save();

            if (! empty($changes)) {
                $this->auditService->log('organization.updated', $unit, $old, $changes);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'organization_unit_id' => $unit->id, 'parent_changed' => $parentChanged]
        );

        return $unit->refresh();
    }

    public function activate(OrganizationUnit $unit): OrganizationUnit
    {
        return $this->setActive($unit, true);
    }

    public function deactivate(OrganizationUnit $unit): OrganizationUnit
    {
        return $this->setActive($unit, false);
    }

    /**
     * ID unit itu sendiri beserta semua ancestor-nya (closure depth 0..N), mis. untuk
     * Rekening Penerimaan / Campaign milik unit pencatat atau unit di atasnya (PRD 22 BR-PHM-04/18).
     *
     * @return SupportCollection<int, int>
     */
    public function ancestorIdsWithSelf(int $unitId): SupportCollection
    {
        return OrganizationUnitClosure::query()
            ->where('descendant_id', $unitId)
            ->pluck('ancestor_id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /**
     * ID unit itu sendiri beserta semua descendant-nya (closure depth 0..N), mis. untuk
     * Petugas Langganan Pundi/Kotak: Amil ber-assignment aktif di unit pemilik atau unit di
     * bawahnya (PRD 22 BR-PHM-11/13).
     *
     * @return SupportCollection<int, int>
     */
    public function descendantIdsWithSelf(int $unitId): SupportCollection
    {
        return OrganizationUnitClosure::query()
            ->where('ancestor_id', $unitId)
            ->pluck('descendant_id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /** Urut dari ancestor terdekat ke terjauh (depth 1..N, self dikecualikan). */
    public function ancestorsOf(OrganizationUnit $unit): Collection
    {
        return OrganizationUnit::query()
            ->join('organization_unit_closures', 'organization_unit_closures.ancestor_id', '=', 'organization_units.id')
            ->where('organization_unit_closures.descendant_id', $unit->id)
            ->where('organization_unit_closures.depth', '>', 0)
            ->orderBy('organization_unit_closures.depth')
            ->select('organization_units.*')
            ->get();
    }

    /** Urut dari descendant terdekat ke terjauh (depth 1..N, self dikecualikan). */
    public function descendantsOf(OrganizationUnit $unit): Collection
    {
        return OrganizationUnit::query()
            ->join('organization_unit_closures', 'organization_unit_closures.descendant_id', '=', 'organization_units.id')
            ->where('organization_unit_closures.ancestor_id', $unit->id)
            ->where('organization_unit_closures.depth', '>', 0)
            ->orderBy('organization_unit_closures.depth')
            ->select('organization_units.*')
            ->get();
    }

    /**
     * Mengaktifkan/menonaktifkan unit. Hanya kolom `is_active` unit ini yang diubah, tanpa
     * menyentuh unit di bawahnya.
     */
    private function setActive(OrganizationUnit $unit, bool $isActive): OrganizationUnit
    {
        $traceId = TraceId::current();

        $unit->update(['is_active' => $isActive]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'organization_unit_id' => $unit->id, 'is_active' => $isActive]
        );

        return $unit;
    }

    /** BR-ORG-02/03/04/11/12: validasi unit_type anak sesuai daftar unit_type parent yang valid. */
    private function validateParentType(string $unitType, ?OrganizationUnit $parent): void
    {
        $allowedParentTypes = OrganizationUnit::EXPECTED_PARENT_TYPE[$unitType] ?? [];

        if ($parent === null) {
            if (! in_array($unitType, OrganizationUnit::ROOT_ALLOWED_TYPES, true)) {
                throw ValidationException::withMessages([
                    'data.attributes.parent_id' => [__('errors.organization_unit.parent_required', ['type' => OrganizationUnit::unitTypeLabel($unitType)])],
                ]);
            }

            return;
        }

        if (! in_array($parent->unit_type, $allowedParentTypes, true)) {
            $allowedLabel = $allowedParentTypes !== []
                ? implode(', ', array_map([OrganizationUnit::class, 'unitTypeLabel'], $allowedParentTypes))
                : __('errors.organization_unit.no_parent_allowed');

            throw ValidationException::withMessages([
                'data.attributes.parent_id' => [__('errors.organization_unit.parent_type_invalid', ['type' => OrganizationUnit::unitTypeLabel($unitType), 'allowed' => $allowedLabel])],
            ]);
        }
    }

    /** ERD.md catatan model organisasi: kolom geografi harus sesuai unit_type, dan entitasnya harus ada. Unit `global` tidak terikat geografi mana pun. */
    private function validateGeographyMapping(string $unitType, array $attributes): void
    {
        $requiredColumn = self::GEOGRAPHY_COLUMN[$unitType] ?? null;

        if ($requiredColumn !== null && empty($attributes[$requiredColumn])) {
            throw ValidationException::withMessages([
                "data.attributes.{$requiredColumn}" => [__('errors.organization_unit.column_required', ['column' => __("validation.attributes.{$requiredColumn}"), 'type' => OrganizationUnit::unitTypeLabel($unitType)])],
            ]);
        }

        foreach (self::GEOGRAPHY_COLUMN as $type => $column) {
            if ($type !== $unitType && ! empty($attributes[$column] ?? null)) {
                throw ValidationException::withMessages([
                    "data.attributes.{$column}" => [__('errors.organization_unit.column_forbidden', ['column' => __("validation.attributes.{$column}"), 'type' => OrganizationUnit::unitTypeLabel($unitType)])],
                ]);
            }
        }
    }

    /** Nama organization_unit wajib unik global, lepas dari unit_type/geografi/parent. */
    private function assertNameIsUnique(string $name, ?int $excludeId = null): void
    {
        $query = OrganizationUnit::query()->where('name', $name);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'data.attributes.name' => [__('errors.organization_unit.name_taken', ['name' => $name])],
            ]);
        }
    }

    /** Kode organization_unit (kalau diisi) wajib unik global, lepas dari unit_type/geografi/parent. */
    private function assertCodeIsUnique(?string $code, ?int $excludeId = null): void
    {
        if ($code === null) {
            return;
        }

        $query = OrganizationUnit::query()->where('code', $code);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'data.attributes.code' => [__('errors.organization_unit.code_taken', ['code' => $code])],
            ]);
        }
    }

    /** BR-ORG-06: parent baru tidak boleh berupa unit itu sendiri atau descendant-nya. */
    private function assertNoCircular(OrganizationUnit $unit, ?int $newParentId): void
    {
        if ($newParentId === null) {
            return;
        }

        if ($newParentId === $unit->id) {
            throw ValidationException::withMessages([
                'data.attributes.parent_id' => [__('errors.organization_unit.self_parent')],
            ]);
        }

        $isDescendant = OrganizationUnitClosure::query()
            ->where('ancestor_id', $unit->id)
            ->where('descendant_id', $newParentId)
            ->exists();

        if ($isDescendant) {
            throw ValidationException::withMessages([
                'data.attributes.parent_id' => [__('errors.organization_unit.circular')],
            ]);
        }
    }

    /** BR-ORG-07/08: insert self-row depth 0 + seluruh ancestor path dari parent. */
    private function attachClosureForNewUnit(OrganizationUnit $unit, ?int $parentId): void
    {
        OrganizationUnitClosure::query()->create([
            'ancestor_id' => $unit->id,
            'descendant_id' => $unit->id,
            'depth' => 0,
        ]);

        if ($parentId === null) {
            return;
        }

        $parentAncestors = OrganizationUnitClosure::query()
            ->where('descendant_id', $parentId)
            ->get(['ancestor_id', 'depth']);

        $rows = $parentAncestors->map(fn ($row) => [
            'ancestor_id' => $row->ancestor_id,
            'descendant_id' => $unit->id,
            'depth' => $row->depth + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        if ($rows !== []) {
            OrganizationUnitClosure::query()->insert($rows);
        }
    }

    /**
     * BR-ORG-08: rebuild closure untuk unit beserta seluruh subtree-nya saat parent_id berubah.
     * Algoritma closure-table re-parenting standar.
     */
    private function reparent(OrganizationUnit $unit, ?int $newParentId): void
    {
        $subtree = OrganizationUnitClosure::query()
            ->where('ancestor_id', $unit->id)
            ->get(['descendant_id', 'depth'])
            ->keyBy('descendant_id');

        $subtreeIds = $subtree->keys()->all();

        OrganizationUnitClosure::query()
            ->whereIn('descendant_id', $subtreeIds)
            ->whereNotIn('ancestor_id', $subtreeIds)
            ->delete();

        if ($newParentId === null) {
            return;
        }

        $newParentAncestors = OrganizationUnitClosure::query()
            ->where('descendant_id', $newParentId)
            ->get(['ancestor_id', 'depth']);

        $rows = [];

        foreach ($subtree as $descendantId => $node) {
            foreach ($newParentAncestors as $ancestor) {
                $rows[] = [
                    'ancestor_id' => $ancestor->ancestor_id,
                    'descendant_id' => $descendantId,
                    'depth' => $ancestor->depth + 1 + $node->depth,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($rows !== []) {
            OrganizationUnitClosure::query()->insert($rows);
        }
    }
}
