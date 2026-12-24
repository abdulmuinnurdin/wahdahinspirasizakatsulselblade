<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\Country\Country;
use App\Models\Province\Province;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data Provinsi: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan ditulis
 * ke Audit Trail dalam transaction yang sama.
 */
class ProvinceService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[ProvinceService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'province';
    }

    protected function masterDataCacheModel(): string
    {
        return Province::class;
    }

    /**
     * Daftar Provinsi (paginate, di-cache). Filter: `country_id`, `is_active`, `search`.
     *
     * @param  array{country_id?: int|string|null, is_active?: bool|null, search?: string|null}  $filters
     * @param  array<int, string>  $with
     */
    public function list(array $filters, int $size, int $page, array $with = []): LengthAwarePaginator
    {
        return $this->rememberMasterDataList(
            $filters + ['with' => $with],
            $size,
            $page,
            function () use ($filters, $size, $page, $with) {
                $query = Province::query();

                if ($with !== []) {
                    $query->with($with);
                }

                if (array_key_exists('country_id', $filters) && $filters['country_id'] !== null) {
                    $query->where('country_id', $filters['country_id']);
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
            }
        );
    }

    /** @param array<int, string> $with */
    public function show(Province $province, array $with = []): Province
    {
        if ($with !== []) {
            $province->load($with);
        }

        return $province;
    }

    /**
     * Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md
     * BR-CODE-03: `{country.code}-{seq}`). Null kalau `countryId` belum dipilih di form.
     */
    public function suggestCode(?int $countryId, CodeGeneratorService $codeGenerator): ?string
    {
        if ($countryId === null) {
            return null;
        }

        $country = Country::query()->find($countryId);

        if ($country === null) {
            return null;
        }

        $sequence = $codeGenerator->nextSequential(Province::class, ['country_id' => $countryId]);

        return "{$country->code}-{$sequence}";
    }

    /** Membuat Provinsi beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): Province
    {
        $traceId = TraceId::current();

        $province = $this->createAudited(fn () => Province::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'province_id' => $province->id]
        );

        return $province;
    }

    /** Mengubah Provinsi. Audit Trail hanya memuat field yang berubah. */
    public function update(Province $province, array $attributes): Province
    {
        $traceId = TraceId::current();

        $this->updateAudited($province, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'province_id' => $province->id]
        );

        return $province;
    }

    public function activate(Province $province): Province
    {
        return $this->setActive($province, true);
    }

    public function deactivate(Province $province): Province
    {
        return $this->setActive($province, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(Province $province, bool $isActive): Province
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($province, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'province_id' => $province->id, 'is_active' => $isActive]
        );

        return $province;
    }
}
