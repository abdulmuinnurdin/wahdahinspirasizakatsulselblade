<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\EducationLevel\EducationLevel;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data tingkat pendidikan: daftar, tambah, ubah, dan aktif/nonaktif. Setiap
 * perubahan ditulis ke Audit Trail dalam transaction yang sama.
 */
class EducationLevelService
{
    use AuditsMasterDataChanges;

    /**
     * @var string
     */
    protected $headerLog = '[EducationLevelService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'education_level';
    }

    /**
     * Daftar tingkat pendidikan (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = EducationLevel::query();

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

        return $query->orderBy('sort_order')->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(EducationLevel $educationLevel): EducationLevel
    {
        return $educationLevel;
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — flat, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(EducationLevel::class);
    }

    /** Membuat tingkat pendidikan beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): EducationLevel
    {
        $traceId = TraceId::current();

        $educationLevel = $this->createAudited(fn () => EducationLevel::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'education_level_id' => $educationLevel->id]
        );

        return $educationLevel;
    }

    /** Mengubah tingkat pendidikan. Audit Trail hanya memuat field yang berubah. */
    public function update(EducationLevel $educationLevel, array $attributes): EducationLevel
    {
        $traceId = TraceId::current();

        $this->updateAudited($educationLevel, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'education_level_id' => $educationLevel->id]
        );

        return $educationLevel->fresh();
    }

    public function activate(EducationLevel $educationLevel): EducationLevel
    {
        return $this->setActive($educationLevel, true);
    }

    public function deactivate(EducationLevel $educationLevel): EducationLevel
    {
        return $this->setActive($educationLevel, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(EducationLevel $educationLevel, bool $isActive): EducationLevel
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($educationLevel, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'education_level_id' => $educationLevel->id, 'is_active' => $isActive]
        );

        return $educationLevel;
    }
}
