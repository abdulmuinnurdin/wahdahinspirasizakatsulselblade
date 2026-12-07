<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\ProgramField\ProgramField;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class ProgramFieldService
{
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[ProgramFieldService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataCacheModule(): string
    {
        return 'program_fields';
    }

    /**
     * @param array{program_cluster_id?: int|string|null, is_active?: bool|null, search?: string|null} $filters
     * @param array<int, string> $with
     */
    public function list(array $filters, int $size, int $page, array $with = []): LengthAwarePaginator
    {
        return $this->rememberMasterDataList(
            $filters + ['with' => $with],
            $size,
            $page,
            function () use ($filters, $size, $page, $with) {
                $query = ProgramField::query();

                if ($with !== []) {
                    $query->with($with);
                }

                if (array_key_exists('program_cluster_id', $filters) && $filters['program_cluster_id'] !== null) {
                    $query->where('program_cluster_id', $filters['program_cluster_id']);
                }

                if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                    $query->where('is_active', $filters['is_active']);
                }

                if (array_key_exists('search', $filters) && filled($filters['search'])) {
                    $query->where('name', 'like', "%{$filters['search']}%");
                }

                return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
            }
        );
    }

    /** @param array<int, string> $with */
    public function show(ProgramField $programField, array $with = []): ProgramField
    {
        if ($with !== []) {
            $programField->load($with);
        }

        return $programField;
    }

    public function create(array $attributes): ProgramField
    {
        $traceId = TraceId::current();

        $programField = ProgramField::query()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'program_field_id' => $programField->id]
        );

        return $programField;
    }

    public function update(ProgramField $programField, array $attributes): ProgramField
    {
        $traceId = TraceId::current();

        $programField->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'program_field_id' => $programField->id]
        );

        return $programField;
    }

    public function activate(ProgramField $programField): ProgramField
    {
        return $this->setActive($programField, true);
    }

    public function deactivate(ProgramField $programField): ProgramField
    {
        return $this->setActive($programField, false);
    }

    private function setActive(ProgramField $programField, bool $isActive): ProgramField
    {
        $traceId = TraceId::current();

        $programField->update(['is_active' => $isActive]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'program_field_id' => $programField->id, 'is_active' => $isActive]
        );

        return $programField;
    }
}
