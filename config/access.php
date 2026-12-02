<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Access Pagination
    |--------------------------------------------------------------------------
    |
    | Dipakai BERSAMA oleh controller API dan controller halaman Blade (menu
    | "Access" -> User/Role), sama polanya dengan config/masterdata.php dan
    | config/administration.php.
    |
    */

    'page_size' => [
        'users' => env('ACCESS_USER_PAGE_SIZE', 10),
        'roles' => env('ACCESS_ROLE_PAGE_SIZE', 10),
    ],

    'max_page_size' => env('ACCESS_MAX_PAGE_SIZE', 100),

];
