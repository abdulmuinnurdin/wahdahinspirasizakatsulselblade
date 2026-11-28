<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Locale
    |--------------------------------------------------------------------------
    |
    | Dipakai sebagai fallback untuk guest yang belum pernah pilih bahasa
    | (session kosong) dan sebagai nilai default kolom users.language.
    | Sesuai ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 1.
    |
    */

    'default' => env('LOCALE_DEFAULT', 'id'),

    /*
    |--------------------------------------------------------------------------
    | Available Locales
    |--------------------------------------------------------------------------
    |
    | Daftar bahasa yang diizinkan dipilih user lewat language switcher.
    | Tambah bahasa baru = tambah satu entry di sini + satu folder
    | resources/lang/{locale}/. Jangan hardcode daftar ini di tempat lain.
    |
    */

    'available' => [
        'id' => ['native' => 'Bahasa Indonesia'],
        'en' => ['native' => 'English'],
    ],

];
