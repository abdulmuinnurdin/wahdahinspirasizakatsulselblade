<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Access Module Strings
    |--------------------------------------------------------------------------
    |
    | Sidebar "Access": User, Role, User Access. Key wajib 1:1 sama dengan
    | resources/lang/en/access.php sesuai ./.claude/skills/msd-laravel-i18n/SKILL.md §2.
    |
    */

    'menu' => 'Akses',

    'users' => [
        'entity' => 'Pengguna',
        'subtitle' => 'Kelola akun pengguna',
    ],

    'roles' => [
        'entity' => 'Peran',
        'subtitle' => 'Data master peran & izin akses',
        'permissions_label' => 'Izin Akses',
        'permissions_count_column' => 'Jumlah Izin Akses',
        'edit_permissions_label' => 'Ubah Izin Akses',
        'category_access' => 'Akses & Peran',
        'category_other' => 'Lainnya',
    ],

    'user_accesses' => [
        'entity' => 'Hak Akses Pengguna',
        'subtitle' => 'Kelola peran dan cakupan akses per pengguna',
    ],

];
