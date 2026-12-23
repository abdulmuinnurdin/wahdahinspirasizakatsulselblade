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

];
