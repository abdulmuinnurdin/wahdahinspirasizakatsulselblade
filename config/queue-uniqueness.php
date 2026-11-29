<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Unique Job Lock TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | Lama waktu (detik) lock ShouldBeUnique bertahan sebagai jaring pengaman
    | kalau job macet/worker crash tanpa melepas lock secara normal. Harus
    | lebih besar dari estimasi durasi terlama job yang memakainya.
    | Ubah via env QUEUE_UNIQUE_TTL_SECONDS tanpa perlu ubah kode.
    |
    */
    'default_ttl_seconds' => env('QUEUE_UNIQUE_TTL_SECONDS', 600),

];
