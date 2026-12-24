<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\Models\ProgramField\ProgramField;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data bidang Program: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class ProgramFieldService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[ProgramFieldService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'program_field';
    }

    protected function masterDataCacheModel(): string
    {
        return ProgramField::class;
    }

    /**
     * Daftar bidang Program (paginate, di-cache). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     * @param  array<int, string>  $with
     */
    public function list(array $filters, int $size, int $page, array $with = []): LengthAwarePaginator
    {
        return $this->rememberMasterDataList(
            $filters + ['with' => $with],
            $size,
            $page,
            function () use ($filters, $size, $page, $with) {
                $query = ProgramField::query();

                if ($with !== []) {
                    $query->with($with);
                }

                if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                    $query->where('is_active', $filters['is_active']);
                }

                if (array_key_exists('search', $filters) && filled($filters['search'])) {
                    $query->where('name', 'like', "%{$filters['search']}%");
                }

                return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
            }
        );
    }

    /** @param array<int, string> $with */
    public function show(ProgramField $programField, array $with = []): ProgramField
    {
        if ($with !== []) {
            $programField->load($with);
        }

        return $programField;
    }

    /** Membuat bidang Program beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): ProgramField
    {
        $traceId = TraceId::current();

        $programField = $this->createAudited(fn () => ProgramField::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'program_field_id' => $programField->id]
        );

        return $programField;
    }

    /** Mengubah bidang Program. Audit Trail hanya memuat field yang berubah. */
    public function update(ProgramField $programField, array $attributes): ProgramField
    {
        $traceId = TraceId::current();

        $this->updateAudited($programField, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'program_field_id' => $programField->id]
        );

        return $programField;
    }

    public function activate(ProgramField $programField): ProgramField
    {
        return $this->setActive($programField, true);
    }

    public function deactivate(ProgramField $programField): ProgramField
    {
        return $this->setActive($programField, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(ProgramField $programField, bool $isActive): ProgramField
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($programField, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'program_field_id' => $programField->id, 'is_active' => $isActive]
        );

        return $programField;
    }
}
