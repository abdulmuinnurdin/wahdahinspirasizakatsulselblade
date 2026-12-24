<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\EmploymentType\EmploymentType;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data jenis hubungan kerja: daftar, tambah, ubah, dan aktif/nonaktif. Setiap
 * perubahan ditulis ke Audit Trail dalam transaction yang sama.
 */
class EmploymentTypeService
{
    use AuditsMasterDataChanges;

    /**
     * @var string
     */
    protected $headerLog = '[EmploymentTypeService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'employment_type';
    }

    /**
     * Daftar jenis hubungan kerja (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = EmploymentType::query();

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

    public function show(EmploymentType $employmentType): EmploymentType
    {
        return $employmentType;
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — flat, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(EmploymentType::class);
    }

    /** Membuat jenis hubungan kerja beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): EmploymentType
    {
        $traceId = TraceId::current();

        $employmentType = $this->createAudited(fn () => EmploymentType::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'employment_type_id' => $employmentType->id]
        );

        return $employmentType;
    }

    /** Mengubah jenis hubungan kerja. Audit Trail hanya memuat field yang berubah. */
    public function update(EmploymentType $employmentType, array $attributes): EmploymentType
    {
        $traceId = TraceId::current();

        $this->updateAudited($employmentType, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'employment_type_id' => $employmentType->id]
        );

        return $employmentType->fresh();
    }

    public function activate(EmploymentType $employmentType): EmploymentType
    {
        return $this->setActive($employmentType, true);
    }

    public function deactivate(EmploymentType $employmentType): EmploymentType
    {
        return $this->setActive($employmentType, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(EmploymentType $employmentType, bool $isActive): EmploymentType
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($employmentType, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'employment_type_id' => $employmentType->id, 'is_active' => $isActive]
        );

        return $employmentType;
    }
}
