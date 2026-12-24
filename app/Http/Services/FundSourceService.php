<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\FundSource\FundSource;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data sumber dana: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class FundSourceService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[FundSourceService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'fund_source';
    }

    protected function masterDataCacheModel(): string
    {
        return FundSource::class;
    }

    /**
     * Daftar sumber dana (paginate, di-cache). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = FundSource::query();

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(FundSource $fundSource): FundSource
    {
        return $fundSource;
    }

    /** Membuat sumber dana beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): FundSource
    {
        $traceId = TraceId::current();

        $fundSource = $this->createAudited(fn () => FundSource::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'fund_source_id' => $fundSource->id]
        );

        return $fundSource;
    }

    /** Mengubah sumber dana. Audit Trail hanya memuat field yang berubah. */
    public function update(FundSource $fundSource, array $attributes): FundSource
    {
        $traceId = TraceId::current();

        $this->updateAudited($fundSource, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'fund_source_id' => $fundSource->id]
        );

        return $fundSource;
    }

    public function activate(FundSource $fundSource): FundSource
    {
        return $this->setActive($fundSource, true);
    }

    public function deactivate(FundSource $fundSource): FundSource
    {
        return $this->setActive($fundSource, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(FundSource $fundSource, bool $isActive): FundSource
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($fundSource, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'fund_source_id' => $fundSource->id, 'is_active' => $isActive]
        );

        return $fundSource;
    }
}
