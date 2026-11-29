<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Idempotency Key TTL
    |--------------------------------------------------------------------------
    |
    | Lama waktu (jam) sebuah Idempotency-Key dianggap masih valid sejak pertama
    | kali dipakai. Setelah lewat TTL, key dianggap kadaluarsa dan boleh
    | dibersihkan oleh job pembersihan terjadwal (lihat msd-laravel-idempotency).
    | Ubah via env IDEMPOTENCY_TTL_HOURS tanpa perlu ubah kode.
    |
    */
    'ttl_hours' => env('IDEMPOTENCY_TTL_HOURS', 12),

];
