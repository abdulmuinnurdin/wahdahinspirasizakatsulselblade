<?php

namespace App\Http\Services;

use App\Models\Position\Position;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class PositionService
{
    /**
     * @var string
     */
    protected $headerLog = '[PositionService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    /** @param array{is_active?: bool|null, search?: string|null} $filters */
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

    /** Saran kode berikutnya untuk form "Tambah" (.prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — flat, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(Position::class);
    }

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

            return $position;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'position_id' => $position->id]
        );

        return $position->loadMissing('eligibleUnitTypes');
    }

    public function update(Position $position, array $attributes): Position
    {
        $traceId = TraceId::current();
        $eligibleUnitTypes = $attributes['eligible_unit_types'] ?? null;
        unset($attributes['eligible_unit_types']);

        TransactionRetry::run(function () use ($position, $attributes, $eligibleUnitTypes) {
            $position->update($attributes);

            if ($eligibleUnitTypes !== null) {
                $position->eligibleUnitTypes()->delete();
                $position->eligibleUnitTypes()->createMany(
                    array_map(static fn (string $unitType) => ['unit_type' => $unitType], $eligibleUnitTypes)
                );
            }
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

    private function setActive(Position $position, bool $isActive): Position
    {
        $traceId = TraceId::current();

        $position->update(['is_active' => $isActive]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'position_id' => $position->id, 'is_active' => $isActive]
        );

        return $position->loadMissing('eligibleUnitTypes');
    }
}
