<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Named Rate Limiters
    |--------------------------------------------------------------------------
    |
    | Setiap limiter yang didaftarkan via RateLimiter::for() di bootstrap/app.php
    | WAJIB mengambil nilainya dari sini, bukan angka literal di closure.
    | Ubah limit cukup lewat env, tanpa ubah kode.
    |
    */

    'api_write' => [
        'max_attempts' => env('RATE_LIMIT_API_WRITE_MAX', 30),
        'decay_minutes' => env('RATE_LIMIT_API_WRITE_DECAY', 1),
    ],

];
