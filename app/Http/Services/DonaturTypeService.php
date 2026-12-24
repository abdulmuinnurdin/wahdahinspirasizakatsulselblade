<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\DonaturType\DonaturType;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data jenis Donatur: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class DonaturTypeService
{
    use AuditsMasterDataChanges;

    protected $headerLog = '[DonaturTypeService] => ';

    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'donatur_type';
    }

    /**
     * Daftar jenis Donatur (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = DonaturType::query();

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(DonaturType $donaturType): DonaturType
    {
        return $donaturType;
    }

    /** Membuat jenis Donatur beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): DonaturType
    {
        $traceId = TraceId::current();

        $donaturType = $this->createAudited(fn () => DonaturType::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'donatur_type_id' => $donaturType->id]
        );

        return $donaturType;
    }

    /** Mengubah jenis Donatur. Audit Trail hanya memuat field yang berubah. */
    public function update(DonaturType $donaturType, array $attributes): DonaturType
    {
        $traceId = TraceId::current();

        $this->updateAudited($donaturType, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'donatur_type_id' => $donaturType->id]
        );

        return $donaturType->fresh();
    }

    public function activate(DonaturType $donaturType): DonaturType
    {
        return $this->setActive($donaturType, true);
    }

    public function deactivate(DonaturType $donaturType): DonaturType
    {
        return $this->setActive($donaturType, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(DonaturType $donaturType, bool $isActive): DonaturType
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($donaturType, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'donatur_type_id' => $donaturType->id, 'is_active' => $isActive]
        );

        return $donaturType;
    }
}
