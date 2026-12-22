<?php

namespace App\Actions\Auth\TwoFactor;

use App\Http\Services\AuthActivityRecorder;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Support\TraceId;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pre-auth: dipanggil SETELAH password valid tapi SEBELUM user benar-benar login
 * (session belum di-regenerate / Sanctum token belum diterbitkan). Menerima User sebagai
 * parameter, tidak pernah menyentuh Auth::user() — beda trust boundary dari
 * TwoFactorAuthenticationService (self-service, authenticated).
 */
final class StartTwoFactorChallengeAction
{
    protected $headerLog = '[StartTwoFactorChallengeAction] => ';

    protected $channelLog = 'auth';

    public function __construct(private readonly AuthActivityRecorder $authActivityRecorder) {}

    public function handle(User $user, string $context, bool $remember = false, ?string $deviceName = null): string
    {
        $traceId = TraceId::current();
        $token = Str::random(64);
        $ttlMinutes = (int) config('two-factor.challenge_ttl_minutes');
        $expiresAt = now()->addMinutes($ttlMinutes);

        $payload = [
            'user_id' => $user->id,
            'context' => $context,
            'remember' => $remember,
            'device_name' => $deviceName,
            'email_otp_hash' => null,
            'email_otp_expires_at' => null,
            'attempts' => 0,
            'expires_at' => $expiresAt->toIso8601String(),
        ];

        if ($user->two_factor_method === 'email') {
            $code = (string) random_int(0, (10 ** (int) config('two-factor.email_otp_length')) - 1);
            $code = str_pad($code, (int) config('two-factor.email_otp_length'), '0', STR_PAD_LEFT);

            $payload['email_otp_hash'] = Hash::make($code);
            $payload['email_otp_expires_at'] = $expiresAt->toIso8601String();

            $user->notify(new TwoFactorCodeNotification($code));
        }

        Cache::put("2fa_challenge:{$token}", $payload, $expiresAt);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => startChallenge : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'context' => $context, 'method' => $user->two_factor_method]
        );

        // Web dan API sama-sama lewat sini; ini BUKAN login sukses (§17.1 catatan, AC-ACT-02).
        $this->authActivityRecorder->twoFactorChallenged($user);

        return $token;
    }

    /** Dipakai tombol "kirim ulang kode" — generate OTP email baru, perbarui entry yang sama. */
    public function resendEmailCode(string $token): bool
    {
        $traceId = TraceId::current();
        $payload = Cache::get("2fa_challenge:{$token}");

        if (! $payload || $payload['email_otp_hash'] === null) {
            return false;
        }

        $user = User::query()->find($payload['user_id']);

        if (! $user) {
            return false;
        }

        $code = (string) random_int(0, (10 ** (int) config('two-factor.email_otp_length')) - 1);
        $code = str_pad($code, (int) config('two-factor.email_otp_length'), '0', STR_PAD_LEFT);

        $expiresAt = now()->addMinutes((int) config('two-factor.challenge_ttl_minutes'));
        $payload['email_otp_hash'] = Hash::make($code);
        $payload['email_otp_expires_at'] = $expiresAt->toIso8601String();
        $payload['expires_at'] = $expiresAt->toIso8601String();

        Cache::put("2fa_challenge:{$token}", $payload, $expiresAt);

        $user->notify(new TwoFactorCodeNotification($code));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'RESENDEMAILCODE => '.$traceId.' => resendEmailCode : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return true;
    }
}
