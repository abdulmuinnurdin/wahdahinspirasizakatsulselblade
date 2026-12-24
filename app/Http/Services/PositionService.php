<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\Position\Position;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data jabatan: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan ditulis
 * ke Audit Trail dalam transaction yang sama.
 */
class PositionService
{
    use AuditsMasterDataChanges;

    /**
     * @var string
     */
    protected $headerLog = '[PositionService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'position';
    }

    /**
     * Daftar jabatan (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = Position::query()->with('eligibleUnitTypes');

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(Position $position): Position
    {
        return $position->loadMissing('eligibleUnitTypes');
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — flat, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(Position::class);
    }

    /**
     * Membuat jabatan beserta jenis unit yang boleh memakainya, dalam satu transaction dengan
     * Audit Trail.
     */
    public function create(array $attributes): Position
    {
        $traceId = TraceId::current();
        $eligibleUnitTypes = $attributes['eligible_unit_types'] ?? null;
        unset($attributes['eligible_unit_types']);

        $position = TransactionRetry::run(function () use ($attributes, $eligibleUnitTypes) {
            $position = Position::query()->create($attributes);

            if ($eligibleUnitTypes !== null) {
                $position->eligibleUnitTypes()->createMany(
                    array_map(static fn (string $unitType) => ['unit_type' => $unitType], $eligibleUnitTypes)
                );
            }

            $this->auditMasterDataCreated($position, $eligibleUnitTypes !== null ? ['eligible_unit_types' => $eligibleUnitTypes] : []);

            return $position;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'position_id' => $position->id]
        );

        return $position->loadMissing('eligibleUnitTypes');
    }

    /** Mengubah jabatan. Kalau `eligible_unit_types` dikirim, daftar lama diganti seluruhnya. */
    public function update(Position $position, array $attributes): Position
    {
        $traceId = TraceId::current();
        $eligibleUnitTypes = $attributes['eligible_unit_types'] ?? null;
        unset($attributes['eligible_unit_types']);

        TransactionRetry::run(function () use ($position, $attributes, $eligibleUnitTypes) {
            $position->update($attributes);
            $oldRelations = [];
            $newRelations = [];

            if ($eligibleUnitTypes !== null) {
                $previousUnitTypes = $this->eligibleUnitTypeValues($position);

                $position->eligibleUnitTypes()->delete();
                $position->eligibleUnitTypes()->createMany(
                    array_map(static fn (string $unitType) => ['unit_type' => $unitType], $eligibleUnitTypes)
                );

                // Relasi bukan kolom model, jadi perubahannya ikut dicatat manual (BR-ACT-10).
                $currentUnitTypes = $this->sortedUnitTypes($eligibleUnitTypes);

                if ($previousUnitTypes !== $currentUnitTypes) {
                    $oldRelations = ['eligible_unit_types' => $previousUnitTypes];
                    $newRelations = ['eligible_unit_types' => $currentUnitTypes];
                }
            }

            $this->auditMasterDataUpdated($position, $oldRelations, $newRelations);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'position_id' => $position->id]
        );

        return $position->fresh()->loadMissing('eligibleUnitTypes');
    }

    public function activate(Position $position): Position
    {
        return $this->setActive($position, true);
    }

    public function deactivate(Position $position): Position
    {
        return $this->setActive($position, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(Position $position, bool $isActive): Position
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($position, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'position_id' => $position->id, 'is_active' => $isActive]
        );

        return $position->loadMissing('eligibleUnitTypes');
    }

    /** @return list<string> */
    private function eligibleUnitTypeValues(Position $position): array
    {
        return $this->sortedUnitTypes($position->eligibleUnitTypes()->pluck('unit_type')->all());
    }

    /**
     * Urutan tidak bermakna, jadi dibandingkan dan dicatat dalam urutan alfabet.
     *
     * @param  list<string>  $unitTypes
     * @return list<string>
     */
    private function sortedUnitTypes(array $unitTypes): array
    {
        $unitTypes = array_values(array_unique($unitTypes));
        sort($unitTypes);

        return $unitTypes;
    }
}
