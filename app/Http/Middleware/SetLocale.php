<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** Menerapkan bahasa aktif untuk setiap request web dan API. */
class SetLocale
{
    /**
     * Terapkan locale aktif untuk request web DAN API berdasarkan prioritas:
     * user login (session web atau token Sanctum) -> users.language, guest -> session
     * (kalau request punya session), fallback -> config('locale.default').
     *
     * Dipasang juga di grup api supaya pesan error/validasi (field `detail` JSON:API)
     * yang ditampilkan halaman admin lewat toast ikut bahasa pilihan user.
     *
     * Sesuai ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 5. Middleware ini hanya
     * membaca & menerapkan locale yang sudah tersimpan; penulisannya ada di
     * App\Listeners\SetUserLocaleOnLogin (saat login) dan App\Http\Services\LocaleService
     * (saat switch manual).
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user() ?? ($request->is('api/*') ? $request->user('sanctum') : null);
        $sessionLocale = $request->hasSession() ? $request->session()->get('locale') : null;

        $locale = $user?->language ?? $sessionLocale ?? config('locale.default');

        if (! array_key_exists($locale, config('locale.available'))) {
            $locale = config('locale.default');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
