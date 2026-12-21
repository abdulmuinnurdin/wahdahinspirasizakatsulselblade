<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\DonaturCategory\DonaturCategory;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class DonaturCategoryService
{
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[DonaturCategoryService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataCacheModel(): string
    {
        return DonaturCategory::class;
    }

    /** @param array{is_active?: bool|null, search?: string|null} $filters */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = DonaturCategory::query();

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(DonaturCategory $donaturCategory): DonaturCategory
    {
        return $donaturCategory;
    }

    public function create(array $attributes): DonaturCategory
    {
        $traceId = TraceId::current();

        $donaturCategory = DonaturCategory::query()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'donatur_category_id' => $donaturCategory->id]
        );

        return $donaturCategory;
    }

    public function update(DonaturCategory $donaturCategory, array $attributes): DonaturCategory
    {
        $traceId = TraceId::current();

        $donaturCategory->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'donatur_category_id' => $donaturCategory->id]
        );

        return $donaturCategory;
    }

    public function activate(DonaturCategory $donaturCategory): DonaturCategory
    {
        return $this->setActive($donaturCategory, true);
    }

    public function deactivate(DonaturCategory $donaturCategory): DonaturCategory
    {
        return $this->setActive($donaturCategory, false);
    }

    private function setActive(DonaturCategory $donaturCategory, bool $isActive): DonaturCategory
    {
        $traceId = TraceId::current();

        $donaturCategory->update(['is_active' => $isActive]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'donatur_category_id' => $donaturCategory->id, 'is_active' => $isActive]
        );

        return $donaturCategory;
    }
}
