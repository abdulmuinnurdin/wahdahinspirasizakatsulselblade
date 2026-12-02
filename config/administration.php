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
    ],

    'max_page_size' => env('ADMINISTRATION_MAX_PAGE_SIZE', 100),

];
