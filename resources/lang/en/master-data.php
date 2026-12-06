<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Master Data Module Strings
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/id/master-data.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'countries' => [
        'entity' => 'Country',
        'subtitle' => 'Country master data',
    ],

    'provinces' => [
        'entity' => 'Province',
        'subtitle' => 'Province master data',
    ],

    'cities' => [
        'entity' => 'City',
        'subtitle' => 'City/regency master data',
    ],

    'outlets' => [
        'entity' => 'Outlet',
        'subtitle' => 'Outlet master data',
    ],

    'organization_units' => [
        'entity' => 'Organization Unit',
        'subtitle' => 'Organization structure: :global, :countries, :provinces, :cities, :outlets',
        'unit_type_global' => 'Headquarters (Global)',
    ],

    'positions' => [
        'entity' => 'Position',
        'subtitle' => 'Position/duty master data',
        'eligibility_label' => 'Eligible Unit Levels',
        'eligibility_hint' => 'Leave all unchecked to allow this position at every organization unit level.',
        'eligibility_all_levels' => 'All levels',
    ],

    'employment_types' => [
        'entity' => 'Employment Type',
        'subtitle' => 'Employment type master data',
    ],

    'education_levels' => [
        'entity' => 'Education Level',
        'subtitle' => 'Education level master data',
        'sort_order_column' => 'Sort Order',
    ],

    'document_types' => [
        'entity' => 'Document Type',
        'subtitle' => 'Document type master data',
    ],

    'donatur_types' => [
        'entity' => 'Donatur Type',
        'subtitle' => 'Donatur type master data (Individual/Institution)',
    ],

    'occupations' => [
        'entity' => 'Occupation',
        'subtitle' => 'Donatur occupation master data',
        'is_entrepreneur_column' => 'Entrepreneur?',
        'is_entrepreneur_hint' => 'Check if this occupation is an entrepreneur/business owner (requires Business Field in the Donatur form).',
    ],

    'business_fields' => [
        'entity' => 'Business Field',
        'subtitle' => 'Donatur business field master data',
    ],

];
