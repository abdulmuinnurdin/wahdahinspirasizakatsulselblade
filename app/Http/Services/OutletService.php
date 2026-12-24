<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\City\City;
use App\Models\Outlet\Outlet;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data Gerai: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan ditulis ke
 * Audit Trail dalam transaction yang sama.
 */
class OutletService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[OutletService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'outlet';
    }

    protected function masterDataCacheModel(): string
    {
        return Outlet::class;
    }

    /**
     * Daftar Gerai (paginate, di-cache). Filter: `city_id`, `is_active`, `search`.
     *
     * @param  array{city_id?: int|string|null, is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = Outlet::query();

            if (array_key_exists('city_id', $filters) && $filters['city_id'] !== null) {
                $query->where('city_id', $filters['city_id']);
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

    public function show(Outlet $outlet): Outlet
    {
        return $outlet;
    }

    /** Saran kode berikutnya (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-03: `{city.code}-{seq}`). */
    public function suggestCode(?int $cityId, CodeGeneratorService $codeGenerator): ?string
    {
        if ($cityId === null) {
            return null;
        }

        $city = City::query()->find($cityId);

        if ($city === null) {
            return null;
        }

        $sequence = $codeGenerator->nextSequential(Outlet::class, ['city_id' => $cityId]);

        return "{$city->code}-{$sequence}";
    }

    /** Membuat Gerai beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): Outlet
    {
        $traceId = TraceId::current();

        $outlet = $this->createAudited(fn () => Outlet::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'outlet_id' => $outlet->id]
        );

        return $outlet;
    }

    /** Mengubah Gerai. Audit Trail hanya memuat field yang berubah. */
    public function update(Outlet $outlet, array $attributes): Outlet
    {
        $traceId = TraceId::current();

        $this->updateAudited($outlet, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'outlet_id' => $outlet->id]
        );

        return $outlet;
    }

    public function activate(Outlet $outlet): Outlet
    {
        return $this->setActive($outlet, true);
    }

    public function deactivate(Outlet $outlet): Outlet
    {
        return $this->setActive($outlet, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(Outlet $outlet, bool $isActive): Outlet
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($outlet, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'outlet_id' => $outlet->id, 'is_active' => $isActive]
        );

        return $outlet;
    }
}
