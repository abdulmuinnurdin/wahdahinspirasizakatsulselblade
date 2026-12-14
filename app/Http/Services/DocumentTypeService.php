<?php

namespace App\Http\Services;

use App\Models\DocumentType\DocumentType;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class DocumentTypeService
{
    /**
     * @var string
     */
    protected $headerLog = '[DocumentTypeService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    /** @param array{is_active?: bool|null, search?: string|null} $filters */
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

    /** Saran kode berikutnya untuk form "Tambah" (.prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — flat, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(DocumentType::class);
    }

    public function create(array $attributes): DocumentType
    {
        $traceId = TraceId::current();

        $documentType = DocumentType::query()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'document_type_id' => $documentType->id]
        );

        return $documentType;
    }

    public function update(DocumentType $documentType, array $attributes): DocumentType
    {
        $traceId = TraceId::current();

        $documentType->update($attributes);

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

    private function setActive(DocumentType $documentType, bool $isActive): DocumentType
    {
        $traceId = TraceId::current();

        $documentType->update(['is_active' => $isActive]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'document_type_id' => $documentType->id, 'is_active' => $isActive]
        );

        return $documentType;
    }
}
