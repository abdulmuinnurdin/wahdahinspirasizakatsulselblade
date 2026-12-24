<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilDocumentRequest;
use App\Http\Services\AmilDocumentService;
use App\Http\Services\FileDownloadRecorder;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilSerializer;
use App\JsonApi\Serializers\DocumentSerializer;
use App\Models\Amil\Amil;
use App\Models\Document\Document;
use App\Models\DocumentType\DocumentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Upload & kepemilikan dokumen Amil (docs/prd/feature/05 FR-AMIL-07/07a). */
class AmilDocumentController extends Controller
{
    /**
     * Mengunggah dokumen Amil. `meta.is_photo_type` memberi tahu client bahwa file ini bisa
     * dijadikan avatar.
     */
    public function store(StoreAmilDocumentRequest $request, Amil $amil, AmilDocumentService $service)
    {
        $this->authorize('update', $amil);

        $document = $service->uploadAndAttach(
            $amil,
            $request->file('document'),
            (int) $request->validated('document_type_id'),
            $request->validated('expires_at'),
        );

        return JsonApi::response(
            JsonApi::document(DocumentSerializer::resource($document), [
                // FR-AMIL-07a: client menampilkan modal "jadikan avatar?" hanya kalau document_type = Foto.
                'meta' => ['is_photo_type' => $document->documentType->code === DocumentType::PHOTO_CODE],
            ]),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/documents/{$document->id}")],
        );
    }

    /**
     * FR-AMIL-07/BR-DOC-04: unduh dokumen privat lewat route+authorization (bukan URL publik).
     * Ownership mismatch (dokumen bukan milik $amil) balas 403, BUKAN 404 — sesuai AC-DOC-01/
     * test scenario PRD 05 (403 dipilih eksplisit supaya tidak ambigu dengan "route tidak ada").
     * Unduhan wajib tercatat sebelum file dikirim, subject = Amil pemilik (09-audit-trail §25 D-04).
     */
    public function download(Request $request, Amil $amil, Document $document, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $amil);
        abort_unless($amil->amilDocuments()->where('document_id', $document->id)->exists(), 403);
        $downloads->recordPrivate($request, $amil, 'amil_document');

        return Storage::disk(config('upload.categories.document.disk'))
            ->download($document->path, $document->original_name);
    }

    public function destroy(Amil $amil, Document $document, AmilDocumentService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($amil->amilDocuments()->where('document_id', $document->id)->exists(), 404);

        $service->detach($amil, $document);

        return response()->noContent();
    }

    public function setAsAvatar(Amil $amil, Document $document, AmilDocumentService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($amil->amilDocuments()->where('document_id', $document->id)->exists(), 404);

        $amil = $service->setAsAvatar($amil, $document);

        return JsonApi::response(JsonApi::document(
            AmilSerializer::resource($amil),
        ));
    }
}
