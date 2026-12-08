<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Program Module Strings
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/en/program.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'menu_group' => 'Program',

    'annual_goals' => [
        'entity' => 'Goals Tahunan',
        'subtitle' => 'Target tahunan yang menjadi induk Program',
        'menu' => 'Goals Tahunan',
    ],

    'annual_goals_status_draft' => 'Draft',
    'annual_goals_status_active' => 'Aktif',
    'annual_goals_status_closed' => 'Ditutup',
    'annual_goals_select_year_first' => 'Pilih tahun untuk menampilkan Goals Tahunan.',
    'annual_goals_no_goal_for_year' => 'Belum ada Goals Tahunan untuk tahun ini.',

    'programs' => [
        'entity' => 'Program',
        'subtitle' => 'Daftar Program kerja per Unit Organisasi',
        'menu' => 'Daftar Program',
    ],

];
