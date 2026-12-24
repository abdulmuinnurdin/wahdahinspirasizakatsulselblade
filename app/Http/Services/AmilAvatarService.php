<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Support\TraceId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * FR-AMIL-07a jalur 2: ganti avatar LANGSUNG (bukan lewat upload dokumen "Foto") — TIDAK
 * membuat entry baru di amil_documents/documents (BR-AMIL-09).
 *
 * BR-AMIL-09 update: avatar HANYA ada di sisi User (users.avatar_path) — Amil tidak punya
 * kolom avatar sendiri lagi. "Ganti/hapus avatar Amil" di endpoint ini sebenarnya
 * mengedit avatar user yang terhubung ke Amil tersebut (ProfileAvatarService), bukan
 * record Amil. Method di class ini tetap menerima/mengembalikan Amil supaya kontrak
 * API/controller tidak berubah.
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
        private readonly ProfileAvatarService $profileAvatarService,
        private readonly AuditService $auditService,
    ) {}

    /** Mengganti avatar akun milik Amil, dengan Audit Trail pada data Amil-nya. */
    public function replace(Amil $amil, UploadedFile $file): Amil
    {
        $traceId = TraceId::current();
        $amil->loadMissing('user');
        $oldPath = $amil->user->avatar_path;

        $this->profileAvatarService->replace($amil->user, $file, 'amil-avatars');

        // BR-AMIL-09: event audit terpisah dari upload dokumen biasa, tetap dicatat
        // di Amil (bukan User) karena pemicunya aksi dari halaman profil Amil.
        $this->auditService->log('amil.avatar.updated', $amil, ['avatar_path' => $oldPath], ['avatar_path' => $amil->user->avatar_path]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REPLACE => '.$traceId.' => replace : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'user_id' => $amil->user_id]
        );

        return $amil->fresh('user');
    }

    /** Menghapus avatar akun milik Amil, dengan Audit Trail pada data Amil-nya. */
    public function remove(Amil $amil): Amil
    {
        $traceId = TraceId::current();
        $amil->loadMissing('user');
        $oldPath = $amil->user->avatar_path;

        $this->profileAvatarService->remove($amil->user);

        $this->auditService->log('amil.avatar.removed', $amil, ['avatar_path' => $oldPath], ['avatar_path' => null]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REMOVE => '.$traceId.' => remove : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'user_id' => $amil->user_id]
        );

        return $amil->fresh('user');
    }
}
