<?php

namespace App\Http\Services\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

/**
 * Cache hasil list() master data yang dipanggil berulang (dropdown cascading Negara ->
 * Provinsi -> Kota -> Outlet, pilihan form SPP, dll), supaya tidak hit DB tiap kali
 * search/filter yang sama diulang.
 *
 * Key versioned per module karena kombinasi filter+page+size terlalu banyak untuk
 * di-forget satu-satu — Cache::tags() tidak didukung store default 'database'. Versi naik
 * lewat App\Models\Concerns\InvalidatesMasterDataCache saat data berubah, sehingga load
 * berikutnya membuat cache baru.
 *
 * Yang disimpan array polos, bukan object: config cache.serializable_classes = false
 * menolak semua class saat unserialize.
 */
trait CachesMasterDataList
{
    /** @return class-string<Model> Model yang memakai InvalidatesMasterDataCache. */
    abstract protected function masterDataCacheModel(): string;

    /**
     * Mengambil list master data dari cache per kombinasi filter dan halaman, atau menjalankan
     * $query lalu menyimpannya.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function rememberMasterDataList(array $filters, int $size, int $page, \Closure $query): LengthAwarePaginator
    {
        $key = $this->masterDataListCacheKey($filters, $size, $page);

        $cached = Cache::get($key);

        // Entry format lama/korup dihitung ulang, bukan bikin error 500 ke client.
        if (is_array($cached) && isset($cached['total'], $cached['items'])) {
            $model = new ($this->masterDataCacheModel());

            return new LengthAwarePaginator(
                array_map(fn (array $item) => $this->unpackModel($model, $item), $cached['items']),
                $cached['total'],
                $size,
                $page,
            );
        }

        $result = $query();

        Cache::put($key, [
            'total' => $result->total(),
            'items' => array_map(fn (Model $model) => $this->packModel($model), $result->items()),
        ], config('cache-ttl.masterdata'));

        return $result;
    }

    /**
     * Relasi yang di-eager-load ikut disimpan (hanya relasi tunggal seperti belongsTo).
     * Model relasinya WAJIB mendaftarkan module list ini di masterDataCacheDependents().
     *
     * @return array{attributes: array<string, mixed>, relations: array<string, array<string, mixed>|null>}
     */
    private function packModel(Model $model): array
    {
        return [
            'attributes' => $model->getAttributes(),
            'relations' => array_map(
                fn (?Model $related) => $related === null ? null : $this->packModel($related),
                $model->getRelations(),
            ),
        ];
    }

    /**
     * Membangun ulang model beserta relasinya dari array yang tersimpan di cache.
     *
     * @param  array{attributes: array<string, mixed>, relations: array<string, array<string, mixed>|null>}  $item
     */
    private function unpackModel(Model $prototype, array $item): Model
    {
        $model = $prototype->newFromBuilder($item['attributes']);

        foreach ($item['relations'] as $name => $related) {
            $model->setRelation(
                $name,
                $related === null ? null : $this->unpackModel($model->{$name}()->getRelated(), $related),
            );
        }

        return $model;
    }

    /** @param array<string, mixed> $filters */
    private function masterDataListCacheKey(array $filters, int $size, int $page): string
    {
        $module = (new ($this->masterDataCacheModel()))->masterDataCacheModule();
        $version = Cache::get("masterdata:{$module}:list:version", 0);
        $hash = md5(json_encode(['filters' => $filters, 'size' => $size, 'page' => $page]));

        return "masterdata:{$module}:list:v{$version}:{$hash}";
    }
}
