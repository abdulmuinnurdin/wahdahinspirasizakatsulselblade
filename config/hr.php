<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HR Module Pagination
    |--------------------------------------------------------------------------
    |
    | page_size per resource dipakai BERSAMA oleh controller API (default saat
    | page.size tidak dikirim) dan controller halaman Blade, sama pola dengan
    | config/masterdata.php (lihat ./.claude/skills/msd-laravel-folder/SKILL.md §2B).
    |
    */

    'page_size' => [
        'leave_types' => env('HR_LEAVE_TYPE_PAGE_SIZE', 10),
        'leave_requests' => env('HR_LEAVE_REQUEST_PAGE_SIZE', 15),
        'attendances' => env('HR_ATTENDANCE_PAGE_SIZE', 25),
    ],

];
