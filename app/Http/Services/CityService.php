<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\City\City;
use App\Models\Province\Province;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data Kota/Kabupaten: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class CityService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[CityService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'city';
    }

    protected function masterDataCacheModel(): string
    {
        return City::class;
    }

    /**
     * Daftar Kota/Kabupaten (paginate, di-cache). Filter: `province_id`, `is_active`, `search`.
     *
     * @param  array{province_id?: int|string|null, is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = City::query();

            if (array_key_exists('province_id', $filters) && $filters['province_id'] !== null) {
                $query->where('province_id', $filters['province_id']);
            }

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $search = $filters['search'];

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(City $city): City
    {
        return $city;
    }

    /** Saran kode berikutnya (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-03: `{province.code}-{seq}`). */
    public function suggestCode(?int $provinceId, CodeGeneratorService $codeGenerator): ?string
    {
        if ($provinceId === null) {
            return null;
        }

        $province = Province::query()->find($provinceId);

        if ($province === null) {
            return null;
        }

        $sequence = $codeGenerator->nextSequential(City::class, ['province_id' => $provinceId]);

        return "{$province->code}-{$sequence}";
    }

    /** Membuat Kota/Kabupaten beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): City
    {
        $traceId = TraceId::current();

        $city = $this->createAudited(fn () => City::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'city_id' => $city->id]
        );

        return $city;
    }

    /** Mengubah Kota/Kabupaten. Audit Trail hanya memuat field yang berubah. */
    public function update(City $city, array $attributes): City
    {
        $traceId = TraceId::current();

        $this->updateAudited($city, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'city_id' => $city->id]
        );

        return $city;
    }

    public function activate(City $city): City
    {
        return $this->setActive($city, true);
    }

    public function deactivate(City $city): City
    {
        return $this->setActive($city, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(City $city, bool $isActive): City
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($city, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'city_id' => $city->id, 'is_active' => $isActive]
        );

        return $city;
    }
}
