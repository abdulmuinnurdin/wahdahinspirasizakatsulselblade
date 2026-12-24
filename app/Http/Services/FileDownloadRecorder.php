<?php

namespace App\Http\Services;

use App\Exceptions\ActivityRecordingFailedException;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

/**
 * Aktivitas unduhan file (docs/prd/feature/09-audit-trail.md FR-ACT-04, §17.1 `download`, AC-ACT-12).
 *
 * Dipanggil controller SETELAH authorization lolos dan SEBELUM file dikirim, sehingga 403
 * tidak menghasilkan baris unduhan (403 baca dicatat `access.denied` oleh RecordAccessDenied).
 * Subject = data pemilik file (Donatur, Mustahik, Amil, transaksi), bukan file-nya, supaya
 * Audit Trail menjawab "siapa mengunduh file milik siapa" dan Unit Pemilik Log ikut pemiliknya.
 */
class FileDownloadRecorder
{
    public const ACTIVITY_DOWNLOADED = 'file.downloaded';

    public const ACTIVITY_VIEWED = 'file.viewed';

    public function __construct(private UserActivityLogger $activityLogger) {}

    /**
     * File privat (KTP, KK, foto, dokumen Amil, bukti transfer): wajib tercatat (§25 D-04).
     * Kegagalan sudah ditulis ke `urgent` oleh recordOrFail(); di sini diubah jadi 503.
     *
     * @throws ActivityRecordingFailedException
     */
    public function recordPrivate(Request $request, Model $owner, string $fileType): void
    {
        try {
            $this->activityLogger->recordOrFail(
                category: UserActivityLog::CATEGORY_DOWNLOAD,
                activity: $this->activity($request),
                subject: $owner,
                metadata: ['file_type' => $fileType],
            );
        } catch (Throwable $e) {
            throw new ActivityRecordingFailedException($e);
        }
    }

    /** File non-privat (mis. PDF tutorial): best-effort, tidak pernah menggagalkan unduhan (BR-ACT-03). */
    public function record(Request $request, string $fileType, ?Model $owner = null): void
    {
        $this->activityLogger->record(
            category: UserActivityLog::CATEGORY_DOWNLOAD,
            activity: $this->activity($request),
            subject: $owner,
            metadata: ['file_type' => $fileType],
        );
    }

    /**
     * Endpoint yang sama dipakai untuk tombol unduh dan pratinjau foto (<img src> di modal).
     * Browser menandai pemuatan gambar dengan `Sec-Fetch-Dest: image` -> `file.viewed`.
     */
    private function activity(Request $request): string
    {
        return $request->headers->get('Sec-Fetch-Dest') === 'image'
            ? self::ACTIVITY_VIEWED
            : self::ACTIVITY_DOWNLOADED;
    }
}
