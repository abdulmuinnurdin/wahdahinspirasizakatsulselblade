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
        'unit_types' => [
            'global' => 'Headquarters (Global)',
            'country' => 'Country',
            'province' => 'Province',
            'city' => 'City',
            'outlet' => 'Outlet',
        ],
        'logo_label' => 'Organization Logo',
        'logo_hint' => 'Optional. Save the unit first, then upload a logo.',
        'change_logo' => 'Change Logo',
        'remove_logo' => 'Remove Logo',
        'remove_logo_confirm' => 'Confirm Remove?',
        'logo_updated' => 'Logo updated successfully.',
        'logo_removed' => 'Logo removed successfully.',
        'logo_upload_failed' => 'Failed to upload logo.',
        'logo_remove_failed' => 'Failed to remove logo.',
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
        'entity' => 'Donor Type',
        'subtitle' => 'Donor type master data (Individual/Institution)',
    ],

    'donatur_categories' => [
        'entity' => 'Donor Category',
        'subtitle' => 'Donor category master data (Zakat, Unrestricted Infaq, Restricted Infaq)',
    ],

    'occupations' => [
        'entity' => 'Occupation',
        'subtitle' => 'Donor occupation master data',
        'is_entrepreneur_column' => 'Entrepreneur?',
        'is_entrepreneur_hint' => 'Check if this occupation is an entrepreneur/business owner (requires Business Field in the Donor form).',
    ],

    'business_fields' => [
        'entity' => 'Business Field',
        'subtitle' => 'Donor business field master data',
    ],

    'payment_methods' => [
        'entity' => 'Payment Method',
        'subtitle' => 'Master data of how funds are received: Cash, E-Wallet/QRIS, and Bank Transfer',
        'group_column' => 'Group',
        'group_placeholder' => 'Select a group',
        'group_locked_hint' => 'The group cannot be changed after saving.',
        'cash_locked_hint' => 'Cash is used by every Zisco transaction, so it cannot be deactivated.',
        'filter_all_groups' => 'All groups',
        'groups' => [
            'cash' => 'Cash',
            'ewallet_qris' => 'E-Wallet/QRIS',
            'bank_transfer' => 'Bank Transfer',
        ],
    ],

    'receiving_accounts' => [
        'entity' => 'Receiving Account',
        'subtitle' => 'Bank accounts or merchant accounts owned by a unit, where non-cash funds arrive',
        'payment_method_column' => 'Method',
        'account_number_column' => 'Account No. / Merchant ID',
        'account_name_column' => 'Account Name',
        'unit_column' => 'Owning Unit',
        'locked_hint' => 'The method and owning unit cannot be changed after saving. If wrong, deactivate it and create a new account.',
        'filter_all_methods' => 'All methods',
    ],

    'program_clusters' => [
        'entity' => 'Program Cluster',
        'subtitle' => 'Program cluster master data',
    ],

    'program_fields' => [
        'entity' => 'Program Field',
        'subtitle' => 'Program field master data',
    ],

    'asnaf_categories' => [
        'entity' => 'Asnaf Category',
        'subtitle' => 'Asnaf category master data (8 zakat recipient groups)',
    ],

    'fund_sources' => [
        'entity' => 'Fund Source',
        'subtitle' => 'Disbursement fund source master data',
    ],

    'distribution_types' => [
        'entity' => 'Distribution Type',
        'subtitle' => 'Distribution type master data',
    ],

];
