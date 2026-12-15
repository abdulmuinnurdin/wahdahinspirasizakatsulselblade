<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Access Module Strings
    |--------------------------------------------------------------------------
    |
    | Sidebar "Access": User, Role, User Access. Key wajib 1:1 sama dengan
    | resources/lang/id/access.php sesuai ./.claude/skills/msd-laravel-i18n/SKILL.md §2.
    |
    */

    'menu' => 'Access',

    'users' => [
        'entity' => 'User',
        'subtitle' => 'Manage user accounts',
    ],

    'roles' => [
        'entity' => 'Role',
        'subtitle' => 'Role & permission master data',
        'permissions_label' => 'Permissions',
        'permissions_count_column' => 'Permission Count',
        'edit_permissions_label' => 'Edit Permissions',
        'category_access' => 'Access & Roles',
        'category_other' => 'Other',
    ],

    'user_accesses' => [
        'entity' => 'User Access',
        'subtitle' => 'Manage role and access scope per user',
    ],

];
