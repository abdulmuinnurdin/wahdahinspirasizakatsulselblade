<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Field Sensitif
    |--------------------------------------------------------------------------
    |
    | Nilai field ini tidak pernah disimpan maupun ditampilkan di Audit Trail. Yang
    | tampil hanya keterangan bahwa field tersebut diisi/diubah dan oleh siapa.
    | Setiap kolom baru dengan cast `encrypted` pada model yang diaudit wajib
    | didaftarkan di sini beserta labelnya di
    | resources/lang/{id,en}/administration.php (audit_logs.sensitive_fields).
    |
    */

    'sensitive_fields' => [
        'nik',
        'npwp',
        'no_kk',
        'phone',
        'whatsapp_number',
        'email',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pembersihan Baris Lama (audit:scrub-sensitive)
    |--------------------------------------------------------------------------
    |
    | Jumlah baris audit_logs yang diperiksa per batch (satu transaction per
    | batch) saat membersihkan nilai field sensitif di baris lama (§25 D-08).
    |
    */

    'scrub_chunk_size' => (int) env('AUDIT_SCRUB_CHUNK_SIZE', 500),

    /*
    |--------------------------------------------------------------------------
    | Kunci HMAC Email (email_hash)
    |--------------------------------------------------------------------------
    |
    | Kunci HMAC-SHA256 untuk email_hash di file log dan audit (BR-ACT-05, §25
    | D-01), lewat App\Support\EmailHash. Sengaja terpisah dari APP_KEY. Kosong =
    | email_hash tidak dicatat sama sekali (fail safe) + peringatan di channel urgent.
    | Mengganti kunci memutus pengelompokan dengan hash lama.
    |
    */

    'hash_key' => env('AUDIT_HASH_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Aktivitas User (user_activity_logs) — kunci metadata yang diizinkan
    |--------------------------------------------------------------------------
    |
    | BR-ACT-04: allowlist, bukan daftar larangan. Kunci lain dibuang diam-diam
    | oleh App\Http\Services\UserActivityLogger. Jangan tambahkan kunci yang bisa
    | berisi request body, query string, password, OTP, token, ID terenkripsi dari
    | URL, email, atau telepon. `filters` hanya menyimpan NAMA filter, bukan nilai.
    |
    */

    'activity_metadata_keys' => [
        'replayed',
        'reason_code',
        'file_type',
        'export_rows',
        'filters',
        // Kategori `auth`: jalur login / cara verifikasi 2FA (password, two_factor, remember, totp, ...).
        'via',
    ],

];
