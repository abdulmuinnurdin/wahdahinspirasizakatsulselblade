<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Master Data Pagination
    |--------------------------------------------------------------------------
    |
    | page_size per resource dipakai BERSAMA oleh controller API (default saat
    | page.size tidak dikirim) dan controller halaman Blade (dipass ke view
    | sebagai PAGE_SIZE JS), supaya keduanya selalu sinkron tanpa duplikasi
    | angka. Ubah lewat env, tanpa ubah kode.
    |
    */

    'max_page_size' => env('MASTERDATA_MAX_PAGE_SIZE', 100),

    'page_size' => [
        'countries' => env('MASTERDATA_COUNTRY_PAGE_SIZE', 10),
        'provinces' => env('MASTERDATA_PROVINCE_PAGE_SIZE', 10),
        'cities' => env('MASTERDATA_CITY_PAGE_SIZE', 10),
        'outlets' => env('MASTERDATA_OUTLET_PAGE_SIZE', 10),
        'organization_units' => env('MASTERDATA_ORGANIZATION_UNIT_PAGE_SIZE', 25),
        'positions' => env('MASTERDATA_POSITION_PAGE_SIZE', 10),
        'employment_types' => env('MASTERDATA_EMPLOYMENT_TYPE_PAGE_SIZE', 10),
        'education_levels' => env('MASTERDATA_EDUCATION_LEVEL_PAGE_SIZE', 10),
        'document_types' => env('MASTERDATA_DOCUMENT_TYPE_PAGE_SIZE', 10),
    ],

];
