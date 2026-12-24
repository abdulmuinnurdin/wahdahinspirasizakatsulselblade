<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDocumentTypeRequest;
use App\Http\Requests\Api\UpdateDocumentTypeRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\DocumentTypeService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DocumentTypeSerializer;
use App\Models\DocumentType\DocumentType;
use Illuminate\Http\Request;

/** Master jenis dokumen (docs/prd/feature/04-master-education-document.md). Tanpa delete, hanya activate/deactivate. */
class DocumentTypeController extends Controller
{
    /** Daftar jenis dokumen (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, DocumentTypeService $service)
    {
        $this->authorize('viewAny', DocumentType::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.document_types')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            DocumentTypeSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(DocumentType $documentType, DocumentTypeService $service)
    {
        $this->authorize('view', DocumentType::class);

        return JsonApi::response(JsonApi::document(
            DocumentTypeSerializer::resource($service->show($documentType)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(DocumentTypeService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', DocumentType::class);

        return JsonApi::response(JsonApi::document(['code' => $service->suggestCode($codeGenerator)]));
    }

    /** Membuat jenis dokumen baru. Balas 201 beserta header Location. */
    public function store(StoreDocumentTypeRequest $request, DocumentTypeService $service)
    {
        $this->authorize('create', DocumentType::class);

        $documentType = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(DocumentTypeSerializer::resource($documentType)),
            201,
            ['Location' => url("/api/v1/document-types/{$documentType->id}")],
        );
    }

    public function update(UpdateDocumentTypeRequest $request, DocumentType $documentType, DocumentTypeService $service)
    {
        $this->authorize('update', DocumentType::class);

        $documentType = $service->update($documentType, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            DocumentTypeSerializer::resource($documentType),
        ));
    }

    public function activate(DocumentType $documentType, DocumentTypeService $service)
    {
        $this->authorize('manage', DocumentType::class);

        return JsonApi::response(JsonApi::document(
            DocumentTypeSerializer::resource($service->activate($documentType)),
        ));
    }

    public function deactivate(DocumentType $documentType, DocumentTypeService $service)
    {
        $this->authorize('manage', DocumentType::class);

        return JsonApi::response(JsonApi::document(
            DocumentTypeSerializer::resource($service->deactivate($documentType)),
        ));
    }
}
