<?php

namespace App\Http\Services;

use App\Models\User;
use App\Support\TraceId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Satu-satunya tempat yang mengubah `users.avatar_path` (BR-AMIL-09: avatar HANYA
 * ada di sisi User — Amil tidak punya kolom avatar sendiri). Dipakai langsung oleh
 * ProfileController (ganti avatar akun sendiri) maupun didelegasikan dari
 * AmilAvatarService/AmilDocumentService (ganti avatar Amil = ganti avatar user
 * terkait), supaya logic compress/resize + hapus file lama tidak terduplikasi.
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

    public function __construct(private readonly FileUploadService $fileUploadService) {}

    public function replace(User $user, UploadedFile $file, string $module = 'profile-avatars'): User
    {
        $traceId = TraceId::current();

        $result = $this->fileUploadService->storeAvatar($file, $module);

        $oldPath = $user->avatar_path;

        $user->update(['avatar_path' => $result->path]);

        if ($oldPath) {
            $this->fileUploadService->delete(config('upload.categories.image.disk'), $oldPath);
        }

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

        $oldPath = $user->avatar_path;

        $user->update(['avatar_path' => $result->path]);

        if ($oldPath) {
            $this->fileUploadService->delete(config('upload.categories.image.disk'), $oldPath);
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REPLACE_FROM_DISK => '.$traceId.' => replaceFromDisk : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return $user->fresh();
    }

    public function remove(User $user): User
    {
        $traceId = TraceId::current();

        if ($user->avatar_path) {
            $this->fileUploadService->delete(config('upload.categories.image.disk'), $user->avatar_path);
        }

        $user->update(['avatar_path' => null]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REMOVE => '.$traceId.' => remove : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return $user->fresh();
    }
}
