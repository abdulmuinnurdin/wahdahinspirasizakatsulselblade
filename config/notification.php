<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Notifikasi in-app (docs/prd/feature/21-notification-locale-web-android.md)
    |--------------------------------------------------------------------------
    |
    | - retention_days: umur maksimal baris `notifications`, sudah maupun belum
    |   dibaca (Q9/Q9a). Dihapus harian oleh `notifications:prune`.
    | - page_size / max_page_size: pagination daftar Notifikasi (API dan halaman
    |   web memakai angka yang sama).
    | - dropdown_size: jumlah Notifikasi terbaru di dropdown lonceng navbar (Q11).
    | - realtime: koneksi browser ke Reverb untuk lonceng (private channel
    |   App.Models.User.{id}). Hanya aktif kalau BROADCAST_CONNECTION=reverb.
    |   Host/port/scheme adalah alamat yang dicapai BROWSER (bisa beda dari
    |   REVERB_HOST yang dipakai server untuk publish, mis. di balik reverse proxy).
    |   `key` adalah app key publik Reverb, bukan secret.
    | - push.driver: `fcm` (Firebase Cloud Messaging, kredensial di
    |   FIREBASE_CREDENTIALS) atau `null` (Push hanya dicatat ke log `api`).
    |
    */

    'retention_days' => (int) env('NOTIFICATION_RETENTION_DAYS', 365),

    'page_size' => (int) env('NOTIFICATION_PAGE_SIZE', 20),

    'max_page_size' => (int) env('NOTIFICATION_MAX_PAGE_SIZE', 100),

    'dropdown_size' => (int) env('NOTIFICATION_DROPDOWN_SIZE', 10),

    'realtime' => [
        'enabled' => env('BROADCAST_CONNECTION') === 'reverb',
        'key' => env('VITE_REVERB_APP_KEY', env('REVERB_APP_KEY')),
        'host' => env('VITE_REVERB_HOST', env('REVERB_HOST', 'localhost')),
        'port' => (int) env('VITE_REVERB_PORT', env('REVERB_PORT', 8080)),
        'scheme' => env('VITE_REVERB_SCHEME', env('REVERB_SCHEME', 'https')),
    ],

    'push' => [
        'driver' => env('NOTIFICATION_PUSH_DRIVER', 'null'),
    ],

];
