<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\ProgramCluster\ProgramCluster;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data cluster Program: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class ProgramClusterService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[ProgramClusterService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'program_cluster';
    }

    protected function masterDataCacheModel(): string
    {
        return ProgramCluster::class;
    }

    /**
     * Daftar cluster Program (paginate, di-cache). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = ProgramCluster::query();

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(ProgramCluster $programCluster): ProgramCluster
    {
        return $programCluster;
    }

    /** Membuat cluster Program beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): ProgramCluster
    {
        $traceId = TraceId::current();

        $programCluster = $this->createAudited(fn () => ProgramCluster::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'program_cluster_id' => $programCluster->id]
        );

        return $programCluster;
    }

    /** Mengubah cluster Program. Audit Trail hanya memuat field yang berubah. */
    public function update(ProgramCluster $programCluster, array $attributes): ProgramCluster
    {
        $traceId = TraceId::current();

        $this->updateAudited($programCluster, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'program_cluster_id' => $programCluster->id]
        );

        return $programCluster;
    }

    public function activate(ProgramCluster $programCluster): ProgramCluster
    {
        return $this->setActive($programCluster, true);
    }

    public function deactivate(ProgramCluster $programCluster): ProgramCluster
    {
        return $this->setActive($programCluster, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(ProgramCluster $programCluster, bool $isActive): ProgramCluster
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($programCluster, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'program_cluster_id' => $programCluster->id, 'is_active' => $isActive]
        );

        return $programCluster;
    }
}
