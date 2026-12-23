<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Dipakai oleh model master data yang listing-nya di-cache lewat
 * App\Http\Services\Concerns\CachesMasterDataList. Setiap tambah/ubah/hapus lewat model
 * otomatis me-forget list model itu dan list lain yang memuat datanya.
 *
 * Perubahan tanpa event model (query builder, WithoutModelEvents) wajib memanggil
 * forgetMasterDataListCache() sendiri.
 */
trait InvalidatesMasterDataCache
{
    abstract public function masterDataCacheModule(): string;

    /**
     * Module lain yang list ter-cache-nya ikut memuat data model ini (relasi eager-load).
     *
     * @return list<string>
     */
    public function masterDataCacheDependents(): array
    {
        return [];
    }

    protected static function bootInvalidatesMasterDataCache(): void
    {
        static::saved(fn ($model) => $model->forgetMasterDataListCache());
        static::deleted(fn ($model) => $model->forgetMasterDataListCache());
    }

    /**
     * Setelah commit, supaya request lain tidak mengisi versi baru dengan data lama.
     *
     * Cache::add() dulu karena DatabaseStore::increment() mengembalikan false (tidak
     * membuat key) kalau key versi belum pernah ada.
     */
    public function forgetMasterDataListCache(): void
    {
        $modules = [$this->masterDataCacheModule(), ...$this->masterDataCacheDependents()];

        DB::afterCommit(function () use ($modules) {
            foreach ($modules as $module) {
                $key = "masterdata:{$module}:list:version";

                Cache::add($key, 0);
                Cache::increment($key);
            }
        });
    }
}
