<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\DocumentType\DocumentType;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data jenis dokumen: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class DocumentTypeService
{
    use AuditsMasterDataChanges;

    /**
     * @var string
     */
    protected $headerLog = '[DocumentTypeService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'document_type';
    }

    /**
     * Daftar jenis dokumen (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = DocumentType::query();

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

    public function show(DocumentType $documentType): DocumentType
    {
        return $documentType;
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — flat, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(DocumentType::class);
    }

    /** Membuat jenis dokumen beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): DocumentType
    {
        $traceId = TraceId::current();

        $documentType = $this->createAudited(fn () => DocumentType::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'document_type_id' => $documentType->id]
        );

        return $documentType;
    }

    /** Mengubah jenis dokumen. Audit Trail hanya memuat field yang berubah. */
    public function update(DocumentType $documentType, array $attributes): DocumentType
    {
        $traceId = TraceId::current();

        $this->updateAudited($documentType, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'document_type_id' => $documentType->id]
        );

        return $documentType->fresh();
    }

    public function activate(DocumentType $documentType): DocumentType
    {
        return $this->setActive($documentType, true);
    }

    public function deactivate(DocumentType $documentType): DocumentType
    {
        return $this->setActive($documentType, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(DocumentType $documentType, bool $isActive): DocumentType
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($documentType, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'document_type_id' => $documentType->id, 'is_active' => $isActive]
        );

        return $documentType;
    }
}
