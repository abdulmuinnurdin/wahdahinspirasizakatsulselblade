<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\Country\Country;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data Negara: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan ditulis ke
 * Audit Trail dalam transaction yang sama.
 */
class CountryService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[CountryService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'country';
    }

    protected function masterDataCacheModel(): string
    {
        return Country::class;
    }

    /**
     * Daftar Negara (paginate, di-cache). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = Country::query();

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

    public function show(Country $country): Country
    {
        return $country;
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — root, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(Country::class);
    }

    /** Membuat Negara beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): Country
    {
        $traceId = TraceId::current();

        $country = $this->createAudited(fn () => Country::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'country_id' => $country->id]
        );

        return $country;
    }

    /** Mengubah Negara. Audit Trail hanya memuat field yang berubah. */
    public function update(Country $country, array $attributes): Country
    {
        $traceId = TraceId::current();

        $this->updateAudited($country, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'country_id' => $country->id]
        );

        return $country;
    }

    public function activate(Country $country): Country
    {
        return $this->setActive($country, true);
    }

    public function deactivate(Country $country): Country
    {
        return $this->setActive($country, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(Country $country, bool $isActive): Country
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($country, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'country_id' => $country->id, 'is_active' => $isActive]
        );

        return $country;
    }
}
