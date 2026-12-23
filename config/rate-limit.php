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

    // Endpoint API Android (mis. GET /api/v1/donation-transactions/mine): dihitung untuk SEMUA
    // method, karena client mobile bisa polling/refresh berulang. Key user_id, fallback IP.
    'api_mobile' => [
        'max_attempts' => env('RATE_LIMIT_API_MOBILE_MAX', 120),
        'decay_minutes' => env('RATE_LIMIT_API_MOBILE_DECAY', 1),
    ],

    // POST /api/v1/auth/login — tanpa ini, restart siklus login->challenge berulang
    // memberi penyerang budget max_verify_attempts (config/two-factor.php) baru tiap kali.
    'login' => [
        'max_attempts' => env('RATE_LIMIT_LOGIN_MAX', 10),
        'decay_minutes' => env('RATE_LIMIT_LOGIN_DECAY', 1),
    ],

    // POST /login (web) — dibaca LoginController::maxAttempts()/decayMinutes() untuk
    // ThrottlesLogins bawaan laravel/ui (key email|IP), bukan RateLimiter::for().
    'web_login' => [
        'max_attempts' => env('RATE_LIMIT_WEB_LOGIN_MAX', 5),
        'decay_minutes' => env('RATE_LIMIT_WEB_LOGIN_DECAY', 1),
    ],

    // POST /password/email (web, guest) — kirim email, wajib dibatasi agar tidak dipakai
    // spam/enumerasi. Key email|IP.
    'password_reset' => [
        'max_attempts' => env('RATE_LIMIT_PASSWORD_RESET_MAX', 5),
        'decay_minutes' => env('RATE_LIMIT_PASSWORD_RESET_DECAY', 1),
    ],

    // GET email/verify/{id}/{hash} + POST email/resend (web, auth) — key user_id.
    'email_verification' => [
        'max_attempts' => env('RATE_LIMIT_EMAIL_VERIFICATION_MAX', 6),
        'decay_minutes' => env('RATE_LIMIT_EMAIL_VERIFICATION_DECAY', 1),
    ],

    // POST /two-factor-challenge (web & API) — key by challenge token/user_id, fallback IP.
    'two_factor_verify' => [
        'max_attempts' => env('RATE_LIMIT_TWO_FACTOR_VERIFY_MAX', 5),
        'decay_minutes' => env('RATE_LIMIT_TWO_FACTOR_VERIFY_DECAY', 1),
    ],

    // GET /administration/audit-logs/export/* — export Excel Audit Trail dibuat sinkron
    // (§25 D-07), jadi dibatasi per user supaya tidak diulang-ulang. Key user_id, fallback IP.
    'audit_export' => [
        'max_attempts' => env('RATE_LIMIT_AUDIT_EXPORT_MAX', 5),
        'decay_minutes' => env('RATE_LIMIT_AUDIT_EXPORT_DECAY', 1),
    ],

    // GET /penghimpunan/export/* — export Excel List/History Penghimpunan dibuat sinkron
    // (PRD 22 §15 CR-E-02), jadi dibatasi per user. Key user_id, fallback IP.
    'penghimpunan_export' => [
        'max_attempts' => env('RATE_LIMIT_PENGHIMPUNAN_EXPORT_MAX', 5),
        'decay_minutes' => env('RATE_LIMIT_PENGHIMPUNAN_EXPORT_DECAY', 1),
    ],

];
