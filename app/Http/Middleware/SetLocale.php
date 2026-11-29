<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLocale
{
    /**
     * Terapkan locale aktif untuk request web berdasarkan prioritas:
     * user login -> users.language, guest -> session, fallback -> config('locale.default').
     *
     * Sesuai ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 5. Middleware ini hanya
     * membaca & menerapkan locale yang sudah tersimpan; penulisannya ada di
     * App\Listeners\SetUserLocaleOnLogin (saat login) dan App\Http\Services\LocaleService
     * (saat switch manual).
     */
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->user()?->language ?? Session::get('locale', config('locale.default'));

        App::setLocale($locale);

        return $next($request);
    }
}
