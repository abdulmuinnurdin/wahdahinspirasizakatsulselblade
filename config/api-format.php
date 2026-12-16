<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Display Timezone
    |--------------------------------------------------------------------------
    |
    | Zona waktu untuk field `*_formatted` di response API (lihat
    | App\Support\ApiFormat). Penyimpanan tetap memakai config('app.timezone').
    |
    */

    'timezone' => env('API_FORMAT_TIMEZONE', 'Asia/Makassar'),

    /*
    |--------------------------------------------------------------------------
    | Month Name Locale
    |--------------------------------------------------------------------------
    |
    | Bahasa nama bulan. Sengaja tidak mengikuti bahasa pilihan user supaya
    | format output API selalu sama.
    |
    */

    'locale' => env('API_FORMAT_LOCALE', 'id'),

];
