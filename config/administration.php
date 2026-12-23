<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Administration Pagination
    |--------------------------------------------------------------------------
    |
    | Dipakai BERSAMA oleh controller API dan controller halaman Blade (menu
    | "Administration"), sama polanya dengan config/masterdata.php dan config/amil.php.
    |
    */

    'page_size' => [
        'audit_logs' => env('ADMINISTRATION_AUDIT_LOG_PAGE_SIZE', 25),
        'user_activity_logs' => env('ADMINISTRATION_ACTIVITY_LOG_PAGE_SIZE', 25),
    ],

    'max_page_size' => env('ADMINISTRATION_MAX_PAGE_SIZE', 100),

    /*
    |--------------------------------------------------------------------------
    | Rentang Tanggal Default Audit Trail
    |--------------------------------------------------------------------------
    |
    | FR-ACT-06: tanpa filter tanggal, tab Aktivitas User (API + halaman) dan tab
    | Perubahan Data (halaman) hanya memuat N hari terakhir, termasuk hari ini,
    | supaya query pada tabel bervolume tinggi tetap ringan.
    |
    */

    'audit_default_days' => (int) env('ADMINISTRATION_AUDIT_DEFAULT_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Export Excel Audit Trail
    |--------------------------------------------------------------------------
    |
    | §25 D-07: export kedua tab Audit Trail diproses langsung (tanpa queue), jadi
    | rentang tanggal wajib diisi dan dibatasi N hari (termasuk tanggal awal dan
    | akhir) supaya satu request tetap ringan.
    |
    */

    'audit_export_max_days' => (int) env('ADMINISTRATION_AUDIT_EXPORT_MAX_DAYS', 31),

];
