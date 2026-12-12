<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Cache;

/**
 * Dipakai oleh model master data geografi (Country, Province, City, Outlet)
 * yang listing-nya di-cache lewat App\Http\Services\Concerns\CachesMasterDataList.
 * Model yang memakai trait ini wajib mendefinisikan method masterDataCacheModule().
 */
trait InvalidatesMasterDataCache
{
    abstract public function masterDataCacheModule(): string;

    protected static function bootInvalidatesMasterDataCache(): void
    {
        static::saved(fn ($model) => $model->forgetMasterDataListCache());
        static::deleted(fn ($model) => $model->forgetMasterDataListCache());
    }

    public function forgetMasterDataListCache(): void
    {
        Cache::increment("masterdata:{$this->masterDataCacheModule()}:list:version");
    }
}
