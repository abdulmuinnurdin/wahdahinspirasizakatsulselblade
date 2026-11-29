<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Jadwal Rekonsiliasi Saldo (harian)
    |--------------------------------------------------------------------------
    |
    | Jam (format HH:MM, timezone sesuai config/app.php) command rekonsiliasi
    | dijalankan otomatis via scheduler setiap hari. Command tetap bisa
    | dijalankan manual on-demand (php artisan wallet:reconcile) di luar jadwal
    | ini. Ubah via env BALANCE_RECONCILE_SCHEDULE_TIME tanpa perlu ubah kode.
    |
    */
    'schedule_time' => env('BALANCE_RECONCILE_SCHEDULE_TIME', '02:00'),

];
