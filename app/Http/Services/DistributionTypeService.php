<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\DistributionType\DistributionType;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data jenis penyaluran: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class DistributionTypeService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[DistributionTypeService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'distribution_type';
    }

    protected function masterDataCacheModel(): string
    {
        return DistributionType::class;
    }

    /**
     * Daftar jenis penyaluran (paginate, di-cache). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = DistributionType::query();

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(DistributionType $distributionType): DistributionType
    {
        return $distributionType;
    }

    /** Membuat jenis penyaluran beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): DistributionType
    {
        $traceId = TraceId::current();

        $distributionType = $this->createAudited(fn () => DistributionType::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'distribution_type_id' => $distributionType->id]
        );

        return $distributionType;
    }

    /** Mengubah jenis penyaluran. Audit Trail hanya memuat field yang berubah. */
    public function update(DistributionType $distributionType, array $attributes): DistributionType
    {
        $traceId = TraceId::current();

        $this->updateAudited($distributionType, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'distribution_type_id' => $distributionType->id]
        );

        return $distributionType;
    }

    public function activate(DistributionType $distributionType): DistributionType
    {
        return $this->setActive($distributionType, true);
    }

    public function deactivate(DistributionType $distributionType): DistributionType
    {
        return $this->setActive($distributionType, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(DistributionType $distributionType, bool $isActive): DistributionType
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($distributionType, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'distribution_type_id' => $distributionType->id, 'is_active' => $isActive]
        );

        return $distributionType;
    }
}
