<?php

namespace App\Http\Services;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\EmailHash;

/**
 * Katalog Aktivitas kategori `auth` (docs/prd/feature/09-audit-trail.md §17.1, FR-ACT-02,
 * BR-ACT-05, AC-ACT-01/02) di atas UserActivityLogger. Satu tempat untuk nama activity
 * dan aturan identitas, dipakai listener event auth web (App\Listeners\RecordAuthActivity)
 * maupun panggilan eksplisit di jalur yang tidak memicu event Laravel (API, 2FA, login gagal).
 *
 * Aturan:
 *  - Best-effort (BR-ACT-03): tidak pernah melempar, response ke user tidak berubah.
 *  - Email tidak pernah disimpan (BR-ACT-05): hanya `email_hash` (HMAC). `user_id` diisi
 *    bila akun ditemukan; bila tidak, Pelaku = guest dan unit kosong (BR-ACT-16).
 *  - Login sukses dicatat SATU kali, setelah 2FA bila 2FA aktif (AC-ACT-02). Langkah
 *    password yang berlanjut ke 2FA hanya mencatat `auth.two_factor.challenged`.
 */
class AuthActivityRecorder
{
    public const LOGIN_SUCCEEDED = 'auth.login.succeeded';

    public const LOGIN_FAILED = 'auth.login.failed';

    public const LOGIN_LOCKED_OUT = 'auth.login.locked_out';

    public const LOGOUT = 'auth.logout';

    public const LOGOUT_ALL = 'auth.logout_all';

    public const TWO_FACTOR_CHALLENGED = 'auth.two_factor.challenged';

    public const TWO_FACTOR_SUCCEEDED = 'auth.two_factor.succeeded';

    public const TWO_FACTOR_FAILED = 'auth.two_factor.failed';

    public const PASSWORD_RESET_REQUESTED = 'auth.password_reset.requested';

    public const PASSWORD_RESET_COMPLETED = 'auth.password_reset.completed';

    public const EMAIL_VERIFIED = 'auth.email.verified';

    /** Nilai `metadata.via`: jalur login / cara verifikasi. */
    public const VIA_PASSWORD = 'password';

    public const VIA_TWO_FACTOR = 'two_factor';

    public const VIA_REMEMBER = 'remember';

    public const VIA_PASSWORD_RESET = 'password_reset';

    public const VIA_RECOVERY_CODE = 'recovery_code';

    public const VIA_CODE = 'code';

    public const REASON_INVALID_CREDENTIALS = 'invalid_credentials';

    public function __construct(private UserActivityLogger $logger) {}

    public function loginSucceeded(User $user, ?string $via = null): void
    {
        $this->success(self::LOGIN_SUCCEEDED, $user, ['via' => $via]);
    }

    /** `$user` = akun dengan email itu bila ada (password salah), null bila tidak dikenal. */
    public function loginFailed(?User $user, ?string $email): void
    {
        $this->failure(self::LOGIN_FAILED, $user, $email, self::REASON_INVALID_CREDENTIALS);
    }

    public function lockedOut(?string $email): void
    {
        $this->failure(self::LOGIN_LOCKED_OUT, $this->findByEmail($email), $email, 'too_many_attempts', UserActivityLog::RESULT_DENIED);
    }

    /** Dipanggil SEBELUM session/token dihapus supaya identitas Pelaku tetap ada (FR-ACT-02). */
    public function logout(User $user): void
    {
        $this->success(self::LOGOUT, $user);
    }

    public function logoutAll(User $user): void
    {
        $this->success(self::LOGOUT_ALL, $user);
    }

    public function twoFactorChallenged(User $user): void
    {
        $this->success(self::TWO_FACTOR_CHALLENGED, $user, ['via' => $user->two_factor_method]);
    }

    public function twoFactorSucceeded(User $user, bool $viaRecoveryCode): void
    {
        $this->success(self::TWO_FACTOR_SUCCEEDED, $user, ['via' => $viaRecoveryCode ? self::VIA_RECOVERY_CODE : self::VIA_CODE]);
    }

    /** `$user` null bila challenge tidak ditemukan (token tidak dikenal). */
    public function twoFactorFailed(?User $user, string $reasonCode): void
    {
        $this->failure(self::TWO_FACTOR_FAILED, $user, null, $reasonCode);
    }

    /** `$linkSent` false: akun tidak ditemukan atau di-throttle broker; response ke user tetap sama. */
    public function passwordResetRequested(?string $email, bool $linkSent, ?string $reasonCode = null): void
    {
        $user = $this->findByEmail($email);

        $this->logger->record(
            UserActivityLog::CATEGORY_AUTH,
            self::PASSWORD_RESET_REQUESTED,
            $linkSent ? UserActivityLog::RESULT_SUCCESS : UserActivityLog::RESULT_FAILED,
            metadata: ['reason_code' => $linkSent ? null : $reasonCode],
            actor: $user,
            actorType: $user === null ? UserActivityLog::ACTOR_GUEST : null,
            emailHash: EmailHash::make($email),
        );
    }

    public function passwordResetCompleted(User $user): void
    {
        $this->success(self::PASSWORD_RESET_COMPLETED, $user);
    }

    public function emailVerified(User $user): void
    {
        $this->success(self::EMAIL_VERIFIED, $user);
    }

    /** @param  array<string, mixed>  $metadata */
    private function success(string $activity, User $user, array $metadata = []): void
    {
        $this->logger->record(
            UserActivityLog::CATEGORY_AUTH,
            $activity,
            metadata: $metadata,
            actor: $user,
        );
    }

    /** Mencatat kegagalan autentikasi. Email hanya disimpan sebagai hash. */
    private function failure(string $activity, ?User $user, ?string $email, string $reasonCode, string $result = UserActivityLog::RESULT_FAILED): void
    {
        $this->logger->record(
            UserActivityLog::CATEGORY_AUTH,
            $activity,
            $result,
            metadata: ['reason_code' => $reasonCode],
            actor: $user,
            // Tanpa actor eksplisit, logger jatuh ke Auth::user(); percobaan dari tamu harus tetap guest.
            actorType: $user === null ? UserActivityLog::ACTOR_GUEST : null,
            emailHash: EmailHash::make($email),
        );
    }

    /** Lookup gagal (mis. DB bermasalah) tidak boleh mengganggu response user (BR-ACT-03). */
    private function findByEmail(?string $email): ?User
    {
        if (EmailHash::normalize($email) === null) {
            return null;
        }

        return rescue(fn () => User::query()->where('email', $email)->first(), null, false);
    }
}
