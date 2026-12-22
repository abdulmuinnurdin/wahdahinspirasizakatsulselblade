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
        'donatur_types' => env('MASTERDATA_DONATUR_TYPE_PAGE_SIZE', 10),
        'donatur_categories' => env('MASTERDATA_DONATUR_CATEGORY_PAGE_SIZE', 10),
        'occupations' => env('MASTERDATA_OCCUPATION_PAGE_SIZE', 10),
        'business_fields' => env('MASTERDATA_BUSINESS_FIELD_PAGE_SIZE', 10),
        'payment_methods' => env('MASTERDATA_PAYMENT_METHOD_PAGE_SIZE', 10),
        'receiving_accounts' => env('MASTERDATA_RECEIVING_ACCOUNT_PAGE_SIZE', 10),
        'zisco_containers' => env('MASTERDATA_ZISCO_CONTAINER_PAGE_SIZE', 10),
        'pickup_schedules' => env('MASTERDATA_PICKUP_SCHEDULE_PAGE_SIZE', 20),
        // History ringkas Pundi/Kotak di detail "Jadwal saya" Android (FR-PHM-11).
        'mobile_pickup_history' => env('MASTERDATA_MOBILE_PICKUP_HISTORY_SIZE', 5),
        'donaturs' => env('MASTERDATA_DONATUR_PAGE_SIZE', 10),
        'donation_transactions' => env('MASTERDATA_DONATION_TRANSACTION_PAGE_SIZE', 10),
        'mustahiks' => env('MASTERDATA_MUSTAHIK_PAGE_SIZE', 10),
        'program_clusters' => env('MASTERDATA_PROGRAM_CLUSTER_PAGE_SIZE', 10),
        'program_fields' => env('MASTERDATA_PROGRAM_FIELD_PAGE_SIZE', 10),
        'asnaf_categories' => env('MASTERDATA_ASNAF_CATEGORY_PAGE_SIZE', 10),
        'fund_sources' => env('MASTERDATA_FUND_SOURCE_PAGE_SIZE', 10),
        'distribution_types' => env('MASTERDATA_DISTRIBUTION_TYPE_PAGE_SIZE', 10),
        'programs' => env('MASTERDATA_PROGRAM_PAGE_SIZE', 10),
        'program_campaigns' => env('MASTERDATA_PROGRAM_CAMPAIGN_PAGE_SIZE', 10),
        'program_disbursements' => env('MASTERDATA_PROGRAM_DISBURSEMENT_PAGE_SIZE', 10),
        'program_monitoring' => env('MASTERDATA_PROGRAM_MONITORING_PAGE_SIZE', 10),
        'annual_goals' => env('MASTERDATA_ANNUAL_GOAL_PAGE_SIZE', 10),
    ],

];
