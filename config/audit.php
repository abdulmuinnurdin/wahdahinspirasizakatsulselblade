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

];
