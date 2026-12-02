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

    'menu' => 'Access',

    'users' => [
        'entity' => 'User',
        'subtitle' => 'Kelola akun user',
    ],

    'roles' => [
        'entity' => 'Role',
        'subtitle' => 'Master data role & permission',
        'permissions_label' => 'Permission',
        'permissions_count_column' => 'Jumlah Permission',
        'edit_permissions_label' => 'Edit Permission',
    ],

    'user_accesses' => [
        'entity' => 'Hak Akses Pengguna',
        'subtitle' => 'Kelola role dan access scope per pengguna',
    ],

];
