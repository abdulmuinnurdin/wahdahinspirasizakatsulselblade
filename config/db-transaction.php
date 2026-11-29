<?php

return [

    /*
    |--------------------------------------------------------------------------
    | DB Transaction Retry Attempts
    |--------------------------------------------------------------------------
    |
    | Jumlah percobaan ulang saat transaction gagal karena deadlock atau lock
    | wait timeout (BUKAN untuk retry exception bisnis seperti
    | InsufficientStockException dll). Retry dilakukan manual dengan backoff +
    | jitter (lihat msd-laravel-db-transaction), bukan lewat argumen $attempts
    | bawaan Laravel yang retry langsung tanpa delay.
    | Ubah via env DB_TRANSACTION_ATTEMPTS tanpa perlu ubah kode.
    |
    */
    'attempts' => env('DB_TRANSACTION_ATTEMPTS', 3),

    /*
    |--------------------------------------------------------------------------
    | Backoff Delay (milliseconds)
    |--------------------------------------------------------------------------
    |
    | Rentang delay sebelum retry berikutnya setelah deadlock/lock timeout.
    | Delay aktual = random antara min-max, dikali nomor percobaan (jitter
    | bertambah makin lama kalau masih gagal), supaya dua transaksi yang
    | sama-sama deadlock tidak langsung retry bersamaan lagi.
    |
    */
    'backoff_min_ms' => env('DB_TRANSACTION_BACKOFF_MIN_MS', 50),
    'backoff_max_ms' => env('DB_TRANSACTION_BACKOFF_MAX_MS', 150),

    /*
    |--------------------------------------------------------------------------
    | Deadlock / Lock Timeout Error Codes
    |--------------------------------------------------------------------------
    |
    | Kode error MySQL yang dianggap layak di-retry otomatis: 1213 (deadlock),
    | 1205 (lock wait timeout). Exception lain (termasuk exception bisnis)
    | TIDAK di-retry, langsung dilempar ulang.
    |
    */
    'retryable_error_codes' => [1213, 1205],

];
