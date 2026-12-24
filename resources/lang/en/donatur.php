<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Donatur Module Strings
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/id/donatur.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'menu' => 'Donor Data',

    'donaturs' => [
        'entity' => 'Donor',
        'subtitle' => 'Donor data',
    ],

    'add_label' => 'Add Donor',
    'create_subtitle' => 'Add new donor data',
    'card_main_data' => 'Main Data',
    'card_identity_data' => 'Identity Data',
    'card_occupation_data' => 'Occupation Data',
    'card_upload_data' => 'Upload Data',

    'wizard_step_main' => 'Main Data',
    'wizard_step_location' => 'Location Data',
    'wizard_step_identity' => 'Identity Data',
    'wizard_step_occupation' => 'Occupation Data',
    'wizard_step_upload' => 'Upload Data',
    'created_continue_hint' => 'Donor data saved successfully. Continue uploading photos/documents below, then click Back to List.',
    'status_active' => 'Active',
    'status_inactive' => 'Inactive',
    'status_blocked' => 'Blocked',
    'activate_action' => 'Activate',
    'deactivate_action' => 'Deactivate',
    'block_action' => 'Block',

    'donatur_code_column' => 'Donor Code',
    'donatur_type_column' => 'Donor Type',
    'category_column' => 'Donor Category',
    'category_required' => 'Select at least one Donor Category.',
    'category_inactive_suffix' => 'inactive',
    'category_auto' => 'automatic',
    'category_auto_hint' => 'Added automatically from a donation transaction',
    'category_none' => 'No category yet',
    'all_categories' => 'All Categories',
    'address_column' => 'Address',
    'phone_column' => 'Phone',
    'country_column' => 'Country',
    'province_column' => 'Province',
    'city_column' => 'City',
    'outlet_column' => 'Outlet',
    'latitude_column' => 'Latitude',
    'longitude_column' => 'Longitude',
    'home_photo_column' => 'Home/Location Photo',
    'gender_column' => 'Gender',
    'gender_male' => 'Male',
    'gender_female' => 'Female',
    'birth_place_column' => 'Birth Place',
    'birth_date_column' => 'Birth Date',
    'nik_column' => 'National ID (NIK)',
    'npwp_column' => 'Tax ID (NPWP)',
    'npwz_column' => 'Zakat Payer ID (NPWZ)',
    'ktp_photo_column' => 'ID Card Photo',
    'kk_photo_column' => 'Family Card Photo',
    'wiz_information_source_column' => 'WIZ Information Source',
    'occupation_column' => 'Occupation',
    'company_name_column' => 'Company Name',
    'job_title_column' => 'Job Title',
    'business_field_column' => 'Business Field',
    'income_column' => 'Income',
    'education_level_column' => 'Education',

    'occupation_search_placeholder' => 'Type to search occupation...',
    'occupation_add_new' => 'Add ":name" as new occupation',
    'occupation_added' => 'New occupation added successfully.',
    'upload_after_save_hint' => 'Save the Donor data first before uploading photos/documents.',
    'upload_label' => 'Upload',
    'download_label' => 'Download',
    'view_file_label' => 'View File',
    'no_file_label' => 'No file yet',
    'photo_uploaded' => 'File uploaded successfully.',
    'photo_upload_failed' => 'Failed to upload file.',

    // Donor Detail tabs (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-07).
    'profile_tab' => 'Profile',
    'donations_tab' => 'Donations',
    'donations_title' => 'Donation History',
    'donations_hint' => 'Program Transactions and Zisco Transactions from Charity Jars owned by this donor, within your unit scope. Charity Box contents placed at this donor are not counted as their donations and are not shown here (see the Charity Box History).',
    'donation_source_column' => 'Source',
    'containers_tab' => 'Charity Jars & Charity Boxes',
    'containers_title' => 'Charity Jars & Charity Boxes',
    'containers_hint' => 'Charity Jars owned by this donor and Charity Boxes placed at their location, within your unit scope.',

];
