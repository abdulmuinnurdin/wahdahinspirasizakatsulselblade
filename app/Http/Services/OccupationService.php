<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\Occupation\Occupation;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/** FR-DNT-10: list() juga dipakai autocomplete field Pekerjaan di form Donatur (filter[search]). */
class OccupationService
{
    use AuditsMasterDataChanges;

    protected $headerLog = '[OccupationService] => ';

    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'occupation';
    }

    /**
     * Daftar pekerjaan (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = Occupation::query();

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(Occupation $occupation): Occupation
    {
        return $occupation;
    }

    /** Membuat pekerjaan beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): Occupation
    {
        $traceId = TraceId::current();

        $occupation = $this->createAudited(fn () => Occupation::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'occupation_id' => $occupation->id]
        );

        return $occupation;
    }

    /** Mengubah pekerjaan. Audit Trail hanya memuat field yang berubah. */
    public function update(Occupation $occupation, array $attributes): Occupation
    {
        $traceId = TraceId::current();

        $this->updateAudited($occupation, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'occupation_id' => $occupation->id]
        );

        return $occupation->fresh();
    }

    public function activate(Occupation $occupation): Occupation
    {
        return $this->setActive($occupation, true);
    }

    public function deactivate(Occupation $occupation): Occupation
    {
        return $this->setActive($occupation, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(Occupation $occupation, bool $isActive): Occupation
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($occupation, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'occupation_id' => $occupation->id, 'is_active' => $isActive]
        );

        return $occupation;
    }
}
