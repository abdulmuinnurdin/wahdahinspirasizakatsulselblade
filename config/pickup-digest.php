<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ringkasan pagi Petugas Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10)
    |--------------------------------------------------------------------------
    |
    | - time: jam kirim harian (HH:MM) untuk scheduler `penghimpunan:pickup-morning-digest`.
    | - timezone: zona waktu jam kirim DAN penentu "hari ini" saat menghitung jadwal hari ini
    |   vs Terlambat. Default WITA (Sulawesi Selatan) karena app.timezone = UTC: jam 06:00 WITA
    |   masih tanggal kemarin di UTC.
    |
    */

    'time' => env('PICKUP_MORNING_DIGEST_TIME', '06:00'),

    'timezone' => env('PICKUP_MORNING_DIGEST_TIMEZONE', 'Asia/Makassar'),

];
