<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\Document\Document;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Manajemen dokumen Amil (docs/prd/feature/05 FR-AMIL-07/07a). Upload dokumen biasa TIDAK
 * mengubah avatar — set-as-avatar adalah aksi terpisah (BR-AMIL-09).
 */
class AmilDocumentService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilDocumentService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly FileUploadService $fileUploadService,
        private readonly ProfileAvatarService $profileAvatarService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Menyimpan file dokumen lalu melampirkannya ke Amil. File ditulis ke disk sebelum transaction
     * database dibuka.
     */
    public function uploadAndAttach(Amil $amil, UploadedFile $file, int $documentTypeId, ?string $expiresAt): Document
    {
        $traceId = TraceId::current();
        $uploaded = $this->fileUploadService->store($file, 'document', 'amil-documents');

        $document = TransactionRetry::run(function () use ($amil, $uploaded, $documentTypeId, $expiresAt) {
            $document = Document::query()->create([
                'document_type_id' => $documentTypeId,
                'path' => $uploaded->path,
                'original_name' => $uploaded->originalName,
                'mime_type' => $uploaded->mime,
                'size' => $uploaded->size,
                'expires_at' => $expiresAt,
            ]);

            $amil->amilDocuments()->create(['document_id' => $document->id]);

            $this->auditService->log('amil.document.created', $amil, null, [
                'document_id' => $document->id, 'document_type_id' => $documentTypeId,
            ]);

            return $document;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPLOAD_AND_ATTACH => '.$traceId.' => uploadAndAttach : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'document_id' => $document->id]
        );

        return $document->loadMissing('documentType');
    }

    /** Lepas kepemilikan (pivot) — TIDAK menghapus file/record documents (bisa masih dirujuk certification/training). */
    public function detach(Amil $amil, Document $document): void
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($amil, $document) {
            $detached = $amil->amilDocuments()->where('document_id', $document->id)->delete();

            if ($detached > 0) {
                $this->auditService->log('amil.document.detached', $amil, [
                    'document_id' => $document->id, 'document_type_id' => $document->document_type_id,
                ], null, null, $amil->user_id);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DETACH => '.$traceId.' => detach : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'document_id' => $document->id]
        );
    }

    /**
     * FR-AMIL-07a jalur 1: dokumen "Foto" yang SUDAH di-upload dijadikan avatar. File asli
     * di storage privat TETAP ADA — hasil compress disimpan terpisah ke storage avatar
     * public (BR-AMIL-08), menghasilkan 2 file fisik.
     *
     * BR-AMIL-09 update: avatar HANYA ada di sisi User, jadi yang diedit adalah
     * `$amil->user->avatar_path` lewat ProfileAvatarService, bukan kolom di Amil.
     */
    public function setAsAvatar(Amil $amil, Document $document): Amil
    {
        $traceId = TraceId::current();
        $amil->loadMissing('user');
        $oldPath = $amil->user->avatar_path;

        $this->profileAvatarService->replaceFromDisk(
            $amil->user,
            config('upload.categories.document.disk'),
            $document->path,
            'amil-avatars',
        );

        // BR-AMIL-09: event terpisah dari amil.document.created (upload) yang memicunya.
        $this->auditService->log('amil.avatar.updated', $amil, ['avatar_path' => $oldPath], ['avatar_path' => $amil->user->avatar_path], null, null, null);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SET_AS_AVATAR => '.$traceId.' => setAsAvatar : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'document_id' => $document->id]
        );

        return $amil->fresh('user');
    }
}
