<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\AsnafCategory\AsnafCategory;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class AsnafCategoryService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[AsnafCategoryService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'asnaf_category';
    }

    protected function masterDataCacheModel(): string
    {
        return AsnafCategory::class;
    }

    /** @param array{is_active?: bool|null, search?: string|null} $filters */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = AsnafCategory::query();

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(AsnafCategory $asnafCategory): AsnafCategory
    {
        return $asnafCategory;
    }

    public function create(array $attributes): AsnafCategory
    {
        $traceId = TraceId::current();

        $asnafCategory = $this->createAudited(fn () => AsnafCategory::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'asnaf_category_id' => $asnafCategory->id]
        );

        return $asnafCategory;
    }

    public function update(AsnafCategory $asnafCategory, array $attributes): AsnafCategory
    {
        $traceId = TraceId::current();

        $this->updateAudited($asnafCategory, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'asnaf_category_id' => $asnafCategory->id]
        );

        return $asnafCategory;
    }

    public function activate(AsnafCategory $asnafCategory): AsnafCategory
    {
        return $this->setActive($asnafCategory, true);
    }

    public function deactivate(AsnafCategory $asnafCategory): AsnafCategory
    {
        return $this->setActive($asnafCategory, false);
    }

    private function setActive(AsnafCategory $asnafCategory, bool $isActive): AsnafCategory
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($asnafCategory, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'asnaf_category_id' => $asnafCategory->id, 'is_active' => $isActive]
        );

        return $asnafCategory;
    }
}
