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

];
