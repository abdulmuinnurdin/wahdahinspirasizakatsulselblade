<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Named Rate Limiters
    |--------------------------------------------------------------------------
    |
    | Setiap limiter yang didaftarkan via RateLimiter::for() di AppServiceProvider::boot()
    | WAJIB mengambil nilainya dari sini, bukan angka literal di closure.
    | Ubah limit cukup lewat env, tanpa ubah kode.
    |
    */

    'api_write' => [
        'max_attempts' => env('RATE_LIMIT_API_WRITE_MAX', 30),
        'decay_minutes' => env('RATE_LIMIT_API_WRITE_DECAY', 1),
    ],

    // POST /api/v1/auth/login — tanpa ini, restart siklus login->challenge berulang
    // memberi penyerang budget max_verify_attempts (config/two-factor.php) baru tiap kali.
    'login' => [
        'max_attempts' => env('RATE_LIMIT_LOGIN_MAX', 10),
        'decay_minutes' => env('RATE_LIMIT_LOGIN_DECAY', 1),
    ],

    // POST /two-factor-challenge (web & API) — key by challenge token/user_id, fallback IP.
    'two_factor_verify' => [
        'max_attempts' => env('RATE_LIMIT_TWO_FACTOR_VERIFY_MAX', 5),
        'decay_minutes' => env('RATE_LIMIT_TWO_FACTOR_VERIFY_DECAY', 1),
    ],

];
