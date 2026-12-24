<?php

namespace App\Actions\Auth\TwoFactor;

use App\Http\Services\AuditService;
use App\Http\Services\AuthActivityRecorder;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TwoFactor\TotpCodeVerifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Pre-auth: sama trust boundary dengan StartTwoFactorChallengeAction. Re-check
 * two_factor_method/confirmed_at dari DB LIVE (bukan percaya snapshot cache saat challenge
 * dimulai) — user bisa disable 2FA dari sesi lain selagi challenge ini pending.
 */
final class VerifyTwoFactorChallengeAction
{
    protected $headerLog = '[VerifyTwoFactorChallengeAction] => ';

    protected $channelLog = 'auth';

    public function __construct(
        private readonly TotpCodeVerifier $totpCodeVerifier,
        private readonly AuditService $auditService,
        private readonly AuthActivityRecorder $authActivityRecorder,
    ) {}

    /** @return array{ok: bool, reason: ?string, user: ?User, remember: bool, device_name: ?string} */
    public function handle(string $token, string $context, ?string $code, ?string $recoveryCode): array
    {
        $traceId = TraceId::current();
        $cacheKey = "2fa_challenge:{$token}";
        $payload = Cache::get($cacheKey);

        if (! $payload || $payload['context'] !== $context) {
            Log::channel($this->channelLog)->warning(
                $this->headerLog.'HANDLE => '.$traceId.' => verifyChallenge : CHALLENGE_NOT_FOUND',
                ['trace_id' => $traceId, 'context' => $context]
            );

            return $this->failure('challenge_invalid', null);
        }

        if (Carbon::parse($payload['expires_at'])->isPast()) {
            Cache::forget($cacheKey);

            return $this->failure('challenge_expired', User::query()->find($payload['user_id']));
        }

        $user = User::query()->find($payload['user_id']);

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            // 2FA dicabut dari sesi lain selagi challenge ini pending — jangan lanjutkan.
            Cache::forget($cacheKey);

            Log::channel($this->channelLog)->warning(
                $this->headerLog.'HANDLE => '.$traceId.' => verifyChallenge : TWO_FACTOR_NO_LONGER_ACTIVE',
                ['trace_id' => $traceId, 'user_id' => $payload['user_id']]
            );

            return $this->failure('challenge_invalid', $user);
        }

        $verified = $recoveryCode !== null
            ? $this->verifyRecoveryCode($user, $recoveryCode)
            : $this->verifyCode($user, $payload, (string) $code);

        if (! $verified) {
            return $this->handleFailedAttempt($cacheKey, $payload, $user, $traceId);
        }

        Cache::forget($cacheKey);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => verifyChallenge : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'via_recovery_code' => $recoveryCode !== null]
        );

        // Login sukses sendiri dicatat pemanggil setelah session/token benar-benar terbit.
        $this->authActivityRecorder->twoFactorSucceeded($user, $recoveryCode !== null);

        return [
            'ok' => true,
            'reason' => null,
            'user' => $user,
            'remember' => (bool) $payload['remember'],
            'device_name' => $payload['device_name'],
        ];
    }

    /** Mencocokkan kode 2FA: TOTP lewat secret user, atau hash OTP email yang belum kedaluwarsa. */
    private function verifyCode(User $user, array $payload, string $code): bool
    {
        if ($user->two_factor_method === 'totp') {
            return $this->totpCodeVerifier->verify((string) $user->two_factor_secret, $code);
        }

        if ($payload['email_otp_hash'] === null || Carbon::parse($payload['email_otp_expires_at'])->isPast()) {
            return false;
        }

        return Hash::check($code, $payload['email_otp_hash']);
    }

    /**
     * Mencocokkan recovery code. Kode yang cocok langsung dihapus (sekali pakai) dan pemakaiannya
     * dicatat di Audit Trail.
     */
    private function verifyRecoveryCode(User $user, string $recoveryCode): bool
    {
        $hashedCodes = $user->two_factor_recovery_codes ?? [];

        foreach ($hashedCodes as $index => $hashedCode) {
            if (Hash::check($recoveryCode, $hashedCode)) {
                unset($hashedCodes[$index]);
                $user->two_factor_recovery_codes = array_values($hashedCodes);
                $user->save();

                $this->auditService->log(
                    'user.two_factor.recovery_code_used',
                    $user,
                    null,
                    ['recovery_codes_remaining' => count($hashedCodes)],
                    null,
                    $user->id,
                );

                return true;
            }
        }

        return false;
    }

    /**
     * Menambah hitungan percobaan gagal tanpa memperpanjang masa berlaku challenge. Challenge
     * dihapus begitu batas `two-factor.max_verify_attempts` tercapai.
     */
    private function handleFailedAttempt(string $cacheKey, array $payload, User $user, string $traceId): array
    {
        $payload['attempts']++;

        Log::channel($this->channelLog)->warning(
            $this->headerLog.'HANDLE => '.$traceId.' => verifyChallenge : CODE_INVALID',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'attempts' => $payload['attempts']]
        );

        if ($payload['attempts'] >= (int) config('two-factor.max_verify_attempts')) {
            Cache::forget($cacheKey);

            Log::channel($this->channelLog)->warning(
                $this->headerLog.'HANDLE => '.$traceId.' => verifyChallenge : MAX_ATTEMPTS_REACHED',
                ['trace_id' => $traceId, 'user_id' => $user->id]
            );

            return $this->failure('max_attempts_reached', $user);
        }

        $remainingSeconds = max(Carbon::parse($payload['expires_at'])->diffInSeconds(now(), false) * -1, 1);
        Cache::put($cacheKey, $payload, now()->addSeconds($remainingSeconds));

        return $this->failure('code_invalid', $user);
    }

    /** @return array{ok: bool, reason: ?string, user: ?User, remember: bool, device_name: ?string} */
    private function failure(string $reason, ?User $user): array
    {
        $this->authActivityRecorder->twoFactorFailed($user, $reason);

        return ['ok' => false, 'reason' => $reason, 'user' => null, 'remember' => false, 'device_name' => null];
    }
}
