<?php

use Laravel\Fortify\Features;

return [

    /*
    |--------------------------------------------------------------------------
    | Fortify — DINONAKTIFKAN SEPENUHNYA
    |--------------------------------------------------------------------------
    |
    | laravel/fortify ada di composer.json hanya sebagai sumber dependency
    | pragmarx/google2fa + bacon/bacon-qr-code (dipakai App\Support\TwoFactor\
    | TotpCodeVerifier). Tanpa file ini, FortifyServiceProvider tetap auto-boot
    | lewat package discovery dan mendaftarkan SEMUA route defaultnya (termasuk
    | /user/two-factor-authentication) dengan config internal vendor (semua
    | fitur enabled) — route itu 500 kalau dipanggil karena User model TIDAK
    | pakai trait TwoFactorAuthenticatable. Login/registrasi/2FA project ini
    | 100% custom (laravel/ui Auth::routes() + modul 2FA sendiri), jadi semua
    | fitur Fortify sengaja dikosongkan di sini.
    |
    */

    'guard' => 'web',
    'middleware' => ['web'],
    'auth_middleware' => 'auth',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'views' => false,
    'home' => '/home',
    'prefix' => '',
    'domain' => null,
    'lowercase_usernames' => false,

    'features' => [],

];
