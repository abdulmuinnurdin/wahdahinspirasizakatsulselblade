<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Master Data Module Strings
    |--------------------------------------------------------------------------
    |
    | Dikelompokkan per sub-array sesuai modul (countries, provinces, cities,
    | outlets, organization_units). Key wajib 1:1 sama dengan
    | resources/lang/en/master-data.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'countries' => [
        'entity' => 'Negara',
        'subtitle' => 'Master data negara',
    ],

    'provinces' => [
        'entity' => 'Provinsi',
        'subtitle' => 'Master data provinsi',
    ],

    'cities' => [
        'entity' => 'Kota',
        'subtitle' => 'Master data kota/kabupaten',
    ],

    'outlets' => [
        'entity' => 'Outlet',
        'subtitle' => 'Master data gerai/outlet',
    ],

    'organization_units' => [
        'entity' => 'Unit Organisasi',
        'subtitle' => 'Struktur organisasi: :countries, :provinces, :cities, :outlets',
    ],

    'positions' => [
        'entity' => 'Jabatan',
        'subtitle' => 'Master data jabatan/amanah',
        'eligibility_label' => 'Eligibility Level Unit',
        'eligibility_hint' => 'Kosongkan semua agar jabatan ini bisa dipakai di semua level unit organisasi.',
        'eligibility_all_levels' => 'Semua level',
    ],

    'employment_types' => [
        'entity' => 'Jenis Hubungan Kerja',
        'subtitle' => 'Master data jenis hubungan kerja',
    ],

    'education_levels' => [
        'entity' => 'Tingkat Pendidikan',
        'subtitle' => 'Master data tingkat pendidikan',
        'sort_order_column' => 'Urutan',
    ],

    'document_types' => [
        'entity' => 'Jenis Dokumen',
        'subtitle' => 'Master data jenis dokumen',
    ],

];
