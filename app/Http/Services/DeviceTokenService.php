<?php

namespace App\Http\Services;

use App\Models\DeviceToken\DeviceToken;
use App\Models\User;
use App\Support\TraceId;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/**
 * Perangkat Terdaftar (docs/prd/feature/21-notification-locale-web-android.md Q8): satu user boleh
 * banyak token; token yang didaftarkan user lain (HP berpindah tangan) pindah ke user baru.
 */
class DeviceTokenService
{
    protected $headerLog = '[DeviceTokenService] => ';

    protected $channelLog = 'frontend';

    /** @return array{0: DeviceToken, 1: bool} token dan apakah baris baru dibuat */
    public function register(User $user, string $token, string $platform): array
    {
        $traceId = TraceId::current();

        try {
            $deviceToken = $this->upsert($user, $token, $platform);
        } catch (UniqueConstraintViolationException) {
            // Dua request bersamaan untuk token yang sama: yang kalah tinggal meng-update.
            $deviceToken = $this->upsert($user, $token, $platform);
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REGISTER => '.$traceId.' => register : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'token' => self::mask($token), 'created' => $deviceToken->wasRecentlyCreated]
        );

        return [$deviceToken, $deviceToken->wasRecentlyCreated];
    }

    /** Idempotent: token yang tidak ada (atau milik user lain) tidak dianggap error. */
    public function unregister(User $user, string $token): void
    {
        $traceId = TraceId::current();

        $deleted = $user->deviceTokens()->where('token', $token)->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UNREGISTER => '.$traceId.' => unregister : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'token' => self::mask($token), 'deleted' => $deleted]
        );
    }

    /** Token tidak ditulis utuh ke log (msd-laravel-logging §6). */
    public static function mask(string $token): string
    {
        return substr($token, 0, 6).'****'.substr($token, -4);
    }

    private function upsert(User $user, string $token, string $platform): DeviceToken
    {
        return DeviceToken::query()->updateOrCreate(
            ['token' => $token],
            ['user_id' => $user->id, 'platform' => $platform, 'last_used_at' => now()],
        );
    }
}
