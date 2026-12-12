<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Amil Pagination
    |--------------------------------------------------------------------------
    |
    | Dipakai BERSAMA oleh controller API dan controller halaman Blade (menu
    | "Data > Amil" di sidebar, terpisah dari Master Data), sama polanya dengan
    | config/masterdata.php.
    |
    */

    'page_size' => env('AMIL_PAGE_SIZE', 15),

    'max_page_size' => env('AMIL_MAX_PAGE_SIZE', 100),

];
