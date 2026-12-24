<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\BusinessField\BusinessField;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data bidang usaha: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class BusinessFieldService
{
    use AuditsMasterDataChanges;

    protected $headerLog = '[BusinessFieldService] => ';

    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'business_field';
    }

    /**
     * Daftar bidang usaha (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = BusinessField::query();

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(BusinessField $businessField): BusinessField
    {
        return $businessField;
    }

    /** Membuat bidang usaha beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): BusinessField
    {
        $traceId = TraceId::current();

        $businessField = $this->createAudited(fn () => BusinessField::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'business_field_id' => $businessField->id]
        );

        return $businessField;
    }

    /** Mengubah bidang usaha. Audit Trail hanya memuat field yang berubah. */
    public function update(BusinessField $businessField, array $attributes): BusinessField
    {
        $traceId = TraceId::current();

        $this->updateAudited($businessField, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'business_field_id' => $businessField->id]
        );

        return $businessField->fresh();
    }

    public function activate(BusinessField $businessField): BusinessField
    {
        return $this->setActive($businessField, true);
    }

    public function deactivate(BusinessField $businessField): BusinessField
    {
        return $this->setActive($businessField, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(BusinessField $businessField, bool $isActive): BusinessField
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($businessField, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'business_field_id' => $businessField->id, 'is_active' => $isActive]
        );

        return $businessField;
    }
}
