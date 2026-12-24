<?php

namespace App\Http\Services;

use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu-satunya tempat yang mengubah `users.avatar_path` (BR-AMIL-09: avatar HANYA
 * ada di sisi User — Amil tidak punya kolom avatar sendiri). Dipakai langsung oleh
 * ProfileController (ganti avatar akun sendiri) maupun didelegasikan dari
 * AmilAvatarService/AmilDocumentService (ganti avatar Amil = ganti avatar user
 * terkait), supaya logic compress/resize + hapus file lama tidak terduplikasi.
 *
 * Audit (FR-ACT-05): `$audit = true` mencatat `user.avatar.updated`/`user.avatar.removed`
 * dalam transaction yang sama dengan update kolomnya. Pemanggil dari sisi Amil membiarkan
 * false karena sudah mencatat `amil.avatar.*` sendiri. File lama baru dihapus setelah
 * commit; file baru dihapus lagi bila transaction gagal (msd-laravel-db-transaction §5).
 */
class ProfileAvatarService
{
    /**
     * @var string
     */
    protected $headerLog = '[ProfileAvatarService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly FileUploadService $fileUploadService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Menyimpan avatar baru untuk user. File lama dihapus setelah commit; $audit menentukan
     * pencatatan Audit Trail.
     */
    public function replace(User $user, UploadedFile $file, string $module = 'profile-avatars', bool $audit = false): User
    {
        $traceId = TraceId::current();

        $result = $this->fileUploadService->storeAvatar($file, $module);

        $this->swap($user, $result->path, $audit ? 'user.avatar.updated' : null, 'REPLACE', 'replace');

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REPLACE => '.$traceId.' => replace : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return $user->fresh();
    }

    /**
     * Varian replace() yang sumbernya file YANG SUDAH ADA di disk lain (bukan upload
     * baru) — dipakai alur "upload dokumen Foto -> jadikan avatar" Amil (FR-AMIL-07a
     * jalur 1).
     */
    public function replaceFromDisk(User $user, string $sourceDisk, string $sourcePath, string $module = 'profile-avatars'): User
    {
        $traceId = TraceId::current();

        $result = $this->fileUploadService->storeAvatarFromDisk($sourceDisk, $sourcePath, $module);

        $this->swap($user, $result->path, null, 'REPLACE_FROM_DISK', 'replaceFromDisk');

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REPLACE_FROM_DISK => '.$traceId.' => replaceFromDisk : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return $user->fresh();
    }

    /**
     * Menghapus avatar user. File fisiknya dihapus setelah commit; $audit menentukan pencatatan
     * Audit Trail.
     */
    public function remove(User $user, bool $audit = false): User
    {
        $traceId = TraceId::current();

        $this->swap($user, null, $audit ? 'user.avatar.removed' : null, 'REMOVE', 'remove');

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REMOVE => '.$traceId.' => remove : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return $user->fresh();
    }

    /** Update `avatar_path` + audit dalam satu transaction; file fisik diurus di luar/after commit. */
    private function swap(User $user, ?string $newPath, ?string $auditEvent, string $action, string $function): void
    {
        $traceId = TraceId::current();
        $disk = config('upload.categories.image.disk');
        $oldPath = $user->avatar_path;

        try {
            TransactionRetry::run(function () use ($user, $newPath, $oldPath, $auditEvent, $disk) {
                $user->update(['avatar_path' => $newPath]);

                if ($auditEvent !== null && $user->wasChanged('avatar_path')) {
                    $this->auditService->log(
                        $auditEvent,
                        $user,
                        ['avatar_path' => $oldPath],
                        ['avatar_path' => $newPath],
                        subjectUserId: $user->id,
                    );
                }

                if ($oldPath && $oldPath !== $newPath) {
                    DB::afterCommit(fn () => $this->fileUploadService->delete($disk, $oldPath));
                }
            });
        } catch (Throwable $e) {
            // Rollback tidak mengembalikan state model di memori.
            $user->forceFill(['avatar_path' => $oldPath])->syncOriginalAttribute('avatar_path');

            if ($newPath) {
                $this->fileUploadService->delete($disk, $newPath);
            }

            if ($e instanceof QueryException) {
                Log::channel('urgent')->error(
                    $this->headerLog.$action.' => '.$traceId.' => '.$function.' : FAILED',
                    ['trace_id' => $traceId, 'source' => $this->channelLog, 'user_id' => $user->id, 'error' => $e->getMessage()]
                );
            }

            throw $e;
        }
    }
}
