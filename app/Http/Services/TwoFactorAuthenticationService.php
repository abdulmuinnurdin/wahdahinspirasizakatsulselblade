<?php

namespace App\Http\Services;

use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use App\Support\TwoFactor\TotpCodeVerifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Self-service terautentikasi (beroperasi di atas $request->user(), BUKAN pre-auth —
 * itu tanggung jawab StartTwoFactorChallengeAction/VerifyTwoFactorChallengeAction).
 */
class TwoFactorAuthenticationService
{
    protected $headerLog = '[TwoFactorAuthenticationService] => ';

    protected $channelLog = 'auth';

    public function __construct(
        private readonly TotpCodeVerifier $totpCodeVerifier,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Membuat secret TOTP baru dan QR code-nya. 2FA belum aktif sampai confirm(), dan setup
     * sebelumnya batal.
     *
     * @return array{secret: string, qr_code_svg: string}
     */
    public function setupTotp(User $user): array
    {
        $traceId = TraceId::current();

        // Setup dipanggil ulang sebelum confirm() -> secret BARU, invalidate yang pending.
        $secret = $this->totpCodeVerifier->generateSecret();

        $user->forceFill([
            'two_factor_method' => 'totp',
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SETUPTOTP => '.$traceId.' => setupTotp : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return [
            'secret' => $secret,
            'qr_code_svg' => $this->totpCodeVerifier->qrCodeSvg(config('app.name'), $user->email, $secret),
        ];
    }

    /** Memilih 2FA lewat email dan mengirim OTP setup. 2FA belum aktif sampai confirm(). */
    public function setupEmail(User $user): void
    {
        $traceId = TraceId::current();

        $user->forceFill([
            'two_factor_method' => 'email',
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        $this->sendSetupOtp($user);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SETUPEMAIL => '.$traceId.' => setupEmail : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );
    }

    public function resendSetupEmailOtp(User $user): void
    {
        if ($user->two_factor_method !== 'email' || $user->two_factor_confirmed_at !== null) {
            throw ValidationException::withMessages(['code' => [__('auth.two_factor.setup_not_pending')]]);
        }

        $this->sendSetupOtp($user);
    }

    /**
     * Mengaktifkan 2FA kalau kode setup benar. Recovery code dikembalikan dalam bentuk asli hanya
     * sekali ini; yang tersimpan hanya hash-nya.
     *
     * @return array<int, string> Recovery codes PLAINTEXT — tampil sekali, tidak pernah lagi setelah ini.
     */
    public function confirm(User $user, string $code): array
    {
        $traceId = TraceId::current();

        if (! $this->verifyPendingSetupCode($user, $code)) {
            Log::channel($this->channelLog)->warning(
                $this->headerLog.'CONFIRM => '.$traceId.' => confirm : CODE_INVALID',
                ['trace_id' => $traceId, 'user_id' => $user->id]
            );

            throw ValidationException::withMessages(['code' => [__('auth.two_factor.code_invalid')]]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        TransactionRetry::run(function () use ($user, $recoveryCodes, $traceId) {
            $user->forceFill([
                'two_factor_confirmed_at' => now(),
                'two_factor_recovery_codes' => array_map(fn (string $plain) => Hash::make($plain), $recoveryCodes),
            ])->save();

            $this->auditService->log('user.two_factor.enabled', $user, null, [
                'two_factor_method' => $user->two_factor_method,
            ], null, $user->id);

            Log::channel($this->channelLog)->info(
                $this->headerLog.'CONFIRM => '.$traceId.' => confirm : SUCCESS',
                ['trace_id' => $traceId, 'user_id' => $user->id, 'method' => $user->two_factor_method]
            );
        });

        if ($user->two_factor_method === 'email') {
            Cache::forget("2fa_setup_otp:{$user->id}");
        }

        return $recoveryCodes;
    }

    /** Menonaktifkan 2FA dan menghapus secret serta recovery code, setelah password dicek. */
    public function disable(User $user, string $password): void
    {
        $traceId = TraceId::current();

        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => [__('auth.password')]]);
        }

        $oldMethod = $user->two_factor_method;

        TransactionRetry::run(function () use ($user, $oldMethod, $traceId) {
            $user->forceFill([
                'two_factor_method' => null,
                'two_factor_secret' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_recovery_codes' => null,
            ])->save();

            $this->auditService->log('user.two_factor.disabled', $user, [
                'two_factor_method' => $oldMethod,
            ], ['two_factor_method' => null], null, $user->id);

            Log::channel($this->channelLog)->info(
                $this->headerLog.'DISABLE => '.$traceId.' => disable : SUCCESS',
                ['trace_id' => $traceId, 'user_id' => $user->id]
            );
        });
    }

    /**
     * Mengganti semua recovery code setelah password dicek. Kode asli hanya dikembalikan sekali
     * ini.
     *
     * @return array<int, string> Recovery codes PLAINTEXT baru — set lama langsung diganti total.
     */
    public function regenerateRecoveryCodes(User $user, string $password): array
    {
        $traceId = TraceId::current();

        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => [__('auth.password')]]);
        }

        if (! $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages(['code' => [__('auth.two_factor.not_enabled')]]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        TransactionRetry::run(function () use ($user, $recoveryCodes, $traceId) {
            $user->forceFill([
                'two_factor_recovery_codes' => array_map(fn (string $plain) => Hash::make($plain), $recoveryCodes),
            ])->save();

            $this->auditService->log('user.two_factor.recovery_codes_regenerated', $user, null, [
                'recovery_codes_count' => count($recoveryCodes),
            ], null, $user->id);

            Log::channel($this->channelLog)->info(
                $this->headerLog.'REGENERATERECOVERYCODES => '.$traceId.' => regenerateRecoveryCodes : SUCCESS',
                ['trace_id' => $traceId, 'user_id' => $user->id]
            );
        });

        return $recoveryCodes;
    }

    /** Mengirim OTP setup ke email user. Yang disimpan di cache hanya hash-nya. */
    private function sendSetupOtp(User $user): void
    {
        $code = (string) random_int(0, (10 ** (int) config('two-factor.email_otp_length')) - 1);
        $code = str_pad($code, (int) config('two-factor.email_otp_length'), '0', STR_PAD_LEFT);

        Cache::put(
            "2fa_setup_otp:{$user->id}",
            ['hash' => Hash::make($code)],
            now()->addMinutes((int) config('two-factor.challenge_ttl_minutes')),
        );

        $user->notify(new TwoFactorCodeNotification($code));
    }

    private function verifyPendingSetupCode(User $user, string $code): bool
    {
        if ($user->two_factor_method === 'totp') {
            return $this->totpCodeVerifier->verify((string) $user->two_factor_secret, $code);
        }

        $setupOtp = Cache::get("2fa_setup_otp:{$user->id}");

        return $setupOtp !== null && Hash::check($code, $setupOtp['hash']);
    }

    /** @return array<int, string> */
    private function generateRecoveryCodes(): array
    {
        $count = (int) config('two-factor.recovery_codes_count');

        return array_map(
            fn () => Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4)),
            range(1, $count),
        );
    }
}
