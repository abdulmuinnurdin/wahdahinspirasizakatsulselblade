<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Dipakai TwoFactorAuthenticationService (setup/confirm/disable, authenticated)
    | dan StartTwoFactorChallengeAction/VerifyTwoFactorChallengeAction (login-time,
    | pre-auth) — satu sumber angka supaya kedua sisi tetap sinkron.
    |
    */

    // Berapa menit challenge token (login-time) valid sebelum harus login ulang dari awal.
    'challenge_ttl_minutes' => env('TWO_FACTOR_CHALLENGE_TTL_MINUTES', 5),

    // Jumlah recovery code yang digenerate saat confirm()/regenerate().
    'recovery_codes_count' => env('TWO_FACTOR_RECOVERY_CODES_COUNT', 8),

    // Batas percobaan kode salah per challenge token sebelum di-invalidate permanen
    // (independen dari RateLimiter::for('two-factor-verify'), defense-in-depth kedua).
    'max_verify_attempts' => env('TWO_FACTOR_MAX_VERIFY_ATTEMPTS', 5),

    // Panjang digit kode OTP email.
    'email_otp_length' => env('TWO_FACTOR_EMAIL_OTP_LENGTH', 6),

    // Jeda minimum antar klik "kirim ulang kode" OTP email.
    'resend_cooldown_seconds' => env('TWO_FACTOR_RESEND_COOLDOWN_SECONDS', 60),

];
