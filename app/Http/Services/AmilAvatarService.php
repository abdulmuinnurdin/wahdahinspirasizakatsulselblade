<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Support\TraceId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * FR-AMIL-07a jalur 2: ganti avatar LANGSUNG (bukan lewat upload dokumen "Foto") — TIDAK
 * membuat entry baru di amil_documents/documents (BR-AMIL-09).
 */
class AmilAvatarService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilAvatarService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly FileUploadService $fileUploadService,
        private readonly AuditService $auditService,
    ) {}

    public function replace(Amil $amil, UploadedFile $file): Amil
    {
        $traceId = TraceId::current();
        $oldPath = $amil->avatar_path;

        $result = $this->fileUploadService->storeAvatar($file, 'amil-avatars');

        if ($amil->avatar_path) {
            $this->fileUploadService->delete('public', $amil->avatar_path);
        }

        $amil->update(['avatar_path' => $result->path]);

        // BR-AMIL-09: event audit terpisah dari upload dokumen biasa.
        $this->auditService->log('amil.avatar.updated', $amil, ['avatar_path' => $oldPath], ['avatar_path' => $result->path]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REPLACE => '.$traceId.' => replace : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id]
        );

        return $amil->fresh();
    }
}
