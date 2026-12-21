<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Notifikasi in-app (.prd/feature/21-notification-locale-web-android.md)
    |--------------------------------------------------------------------------
    |
    | - retention_days: umur maksimal baris `notifications`, sudah maupun belum
    |   dibaca (Q9/Q9a). Dihapus harian oleh `notifications:prune`.
    | - page_size / max_page_size: pagination daftar Notifikasi (API dan halaman
    |   web memakai angka yang sama).
    | - dropdown_size: jumlah Notifikasi terbaru di dropdown lonceng navbar (Q11).
    |
    */

    'retention_days' => (int) env('NOTIFICATION_RETENTION_DAYS', 365),

    'page_size' => (int) env('NOTIFICATION_PAGE_SIZE', 20),

    'max_page_size' => (int) env('NOTIFICATION_MAX_PAGE_SIZE', 100),

    'dropdown_size' => (int) env('NOTIFICATION_DROPDOWN_SIZE', 10),

];
