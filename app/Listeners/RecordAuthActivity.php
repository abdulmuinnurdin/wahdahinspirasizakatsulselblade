<?php

namespace App\Listeners;

use App\Http\Services\AuthActivityRecorder;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;

/**
 * Aktivitas `auth` dari event Laravel yang memang terpicu di aplikasi ini (FR-ACT-02).
 * Ditemukan otomatis oleh event discovery (method `handle*`). Sengaja sinkron (bukan
 * ShouldQueue): Logout harus membaca identitas sebelum session dihapus, dan IP/user agent
 * diambil dari request yang sedang berjalan.
 *
 * Tidak didengar di sini karena tidak terpicu atau dicatat eksplisit:
 *  - `Failed`: LoginController tidak memakai Auth::attempt() -> dicatat di LoginController.
 *  - Login API (Sanctum) tidak memicu `Login` -> dicatat di AuthenticateUser / Api AuthController.
 *  - `PasswordResetLinkSent` hanya terpicu bila akun ada -> dicatat di ForgotPasswordController
 *    supaya permintaan ke email tak dikenal juga tercatat (tanpa mengubah response).
 */
class RecordAuthActivity
{
    public function __construct(private AuthActivityRecorder $recorder) {}

    /**
     * Web: LoginController (tanpa 2FA), TwoFactorChallengeController (setelah kode benar),
     * login otomatis setelah reset password, dan login dari cookie "ingat saya". Langkah
     * password yang berlanjut ke 2FA tidak memanggil Auth::login(), jadi tidak ada baris
     * ganda (AC-ACT-02).
     */
    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->recorder->loginSucceeded($event->user, $this->loginVia($event));
        }
    }

    /** Web: ThrottlesLogins di LoginController. API: response limiter `login` (AppServiceProvider). */
    public function handleLockout(Lockout $event): void
    {
        $request = $event->request;

        $this->recorder->lockedOut($request->input('email', $request->input('data.attributes.email')));
    }

    /** Terpicu SessionGuard::logout() sebelum session di-invalidate; user diambil dari event. */
    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->recorder->logout($event->user);
        }
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            $this->recorder->passwordResetCompleted($event->user);
        }
    }

    public function handleVerified(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->recorder->emailVerified($event->user);
        }
    }

    /** Menebak cara login dari guard dan URL: remember me, 2FA, reset password, atau password. */
    private function loginVia(Login $event): ?string
    {
        $guard = Auth::guard($event->guard);

        if (method_exists($guard, 'viaRemember') && $guard->viaRemember()) {
            return AuthActivityRecorder::VIA_REMEMBER;
        }

        $request = request();

        return match (true) {
            $request->is('two-factor-challenge') => AuthActivityRecorder::VIA_TWO_FACTOR,
            $request->is('password/reset') => AuthActivityRecorder::VIA_PASSWORD_RESET,
            $request->is('login') => AuthActivityRecorder::VIA_PASSWORD,
            default => null,
        };
    }
}
