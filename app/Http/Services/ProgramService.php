<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\Program\Program;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class ProgramService
{
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[ProgramService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataCacheModule(): string
    {
        return 'programs';
    }

    /** @param array{program_field_id?: int|string|null, is_active?: bool|null, search?: string|null} $filters */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = Program::query();

            if (array_key_exists('program_field_id', $filters) && $filters['program_field_id'] !== null) {
                $query->where('program_field_id', $filters['program_field_id']);
            }

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(Program $program): Program
    {
        return $program;
    }

    public function create(array $attributes): Program
    {
        $traceId = TraceId::current();

        $program = Program::query()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'program_id' => $program->id]
        );

        return $program;
    }

    public function update(Program $program, array $attributes): Program
    {
        $traceId = TraceId::current();

        $program->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'program_id' => $program->id]
        );

        return $program;
    }

    public function activate(Program $program): Program
    {
        return $this->setActive($program, true);
    }

    public function deactivate(Program $program): Program
    {
        return $this->setActive($program, false);
    }

    private function setActive(Program $program, bool $isActive): Program
    {
        $traceId = TraceId::current();

        $program->update(['is_active' => $isActive]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'program_id' => $program->id, 'is_active' => $isActive]
        );

        return $program;
    }
}
