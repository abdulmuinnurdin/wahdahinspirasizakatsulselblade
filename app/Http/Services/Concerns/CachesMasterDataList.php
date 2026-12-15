<?php

namespace App\Http\Services\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

/**
 * Cache hasil list() master data geografi (Country/Province/City/Outlet) yang
 * dipanggil berulang oleh dropdown cascading (Negara -> Provinsi -> Kota -> Outlet)
 * di form Amil/Donatur, supaya tidak hit DB tiap kali search/filter yang sama diulang.
 *
 * Key versioned per module (lihat masterDataCacheModule()) karena kombinasi
 * filter+page+size terlalu banyak untuk di-forget satu-satu — Cache::tags()
 * tidak didukung store default 'database', jadi dipakai pola versioned key
 * (naik lewat App\Models\Concerns\InvalidatesMasterDataCache saat data berubah).
 */
trait CachesMasterDataList
{
    abstract protected function masterDataCacheModule(): string;

    /**
     * @param  array<string, mixed>  $filters
     *
     * Tidak pakai Cache::remember() langsung: store default 'database' menyimpan
     * object ter-serialize, dan entry lama bisa gagal di-unserialize (jadi
     * __PHP_Incomplete_Class) kalau class model master data pernah di-rename/
     * dipindah namespace. Validasi tipe di sini supaya cache basi/korup seperti
     * itu otomatis dihitung ulang, bukan bikin TypeError 500 ke client.
     */
    protected function rememberMasterDataList(array $filters, int $size, int $page, \Closure $query): LengthAwarePaginator
    {
        $key = $this->masterDataListCacheKey($filters, $size, $page);

        $cached = Cache::get($key);

        if ($cached instanceof LengthAwarePaginator) {
            return $cached;
        }

        Cache::forget($key);

        $result = $query();

        Cache::put($key, $result, config('cache-ttl.masterdata'));

        return $result;
    }

    /** @param array<string, mixed> $filters */
    private function masterDataListCacheKey(array $filters, int $size, int $page): string
    {
        $module = $this->masterDataCacheModule();
        $version = Cache::get("masterdata:{$module}:list:version", 0);
        $hash = md5(json_encode(['filters' => $filters, 'size' => $size, 'page' => $page]));

        return "masterdata:{$module}:list:v{$version}:{$hash}";
    }
}
