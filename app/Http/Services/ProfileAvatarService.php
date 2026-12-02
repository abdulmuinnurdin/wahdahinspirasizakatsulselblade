<?php

namespace App\Http\Services;

use App\Models\User;
use App\Support\TraceId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Ganti/hapus foto profil akun (users.avatar_path). Mengikuti pola yang sama dengan
 * AmilAvatarService (compress/resize wajib lewat FileUploadService::storeAvatar(),
 * ./.claude/skills/msd-laravel-upload/SKILL.md).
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

    public function replace(User $user, UploadedFile $file): User
    {
        $traceId = TraceId::current();

        $result = $this->fileUploadService->storeAvatar($file, 'profile-avatars');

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
