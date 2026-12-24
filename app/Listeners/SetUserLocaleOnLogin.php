<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

/** Menerapkan bahasa tersimpan milik user begitu login web berhasil. */
class SetUserLocaleOnLogin
{
    /**
     * Sinkronkan locale aktif ke bahasa tersimpan milik user begitu login berhasil,
     * supaya halaman berikutnya langsung render dengan bahasa tersebut tanpa perlu
     * switch manual. Hanya berlaku untuk login guard "web" (session) karena event ini
     * di-dispatch Auth::attempt()/Auth::login() — login API (Sanctum token) tidak lewat
     * jalur ini. Sesuai ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 6.
     */
    public function handle(Login $event): void
    {
        $locale = $event->user->language ?? config('locale.default');

        Session::put('locale', $locale);
        App::setLocale($locale);
    }
}
