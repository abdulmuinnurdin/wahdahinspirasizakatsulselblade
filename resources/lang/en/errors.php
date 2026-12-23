<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Business Error Messages
    |--------------------------------------------------------------------------
    |
    | Pesan error bisnis/validasi dari Service, Controller, FormRequest, dan
    | JsonApiErrors (field `detail` JSON:API). Key wajib 1:1 sama dengan
    | resources/lang/id/errors.php sesuai msd-laravel-i18n §2. Kode BR-xxx
    | di komentar = rujukan aturan bisnis di PRD.
    |
    */

    'auth' => [
        'invalid_credentials' => 'Incorrect email or password.',
    ],

    'json_api' => [
        'type_mismatch' => 'The resource type does not match this endpoint.',
        'unsupported_media_type' => 'Use application/vnd.api+json without parameters other than ext and profile.',
        'unauthenticated' => 'Invalid credentials or token not found.',
        'forbidden' => 'You are not allowed to access this data.',
        'server_error' => 'A server error occurred.',
    ],

    'activity' => [
        // §25 D-04: private document downloads are refused when the audit record cannot be written.
        'download_unavailable' => 'The download cannot be processed right now because audit recording failed. Please try again in a moment.',
    ],

    'idempotency' => [
        'key_required' => 'The Idempotency-Key header is required (255 characters at most).',
        'key_reused' => 'This Idempotency-Key was already used for a different request.',
        'still_processing' => 'The same request is still being processed. Please try again shortly.',
    ],

    'locale' => [
        'unsupported' => 'Unsupported language.',
    ],

    'scope' => [
        'donatur_create' => 'You are not allowed to create a Donor in that outlet.',
        'donatur_move' => 'You are not allowed to move the Donor to that outlet.',
        'mustahik_create' => 'You are not allowed to create a Mustahik in that outlet.',
        'mustahik_move' => 'You are not allowed to move the Mustahik to that outlet.',
        'campaign_create' => 'You are not allowed to create a Campaign in that Program.',
        'program_create' => 'You are not allowed to create a Program in that Organization Unit.',
        'program_move' => 'You are not allowed to move the Program to that Organization Unit.',
        'disbursement_submit' => 'You are not allowed to submit a disbursement request for that activity.',
    ],

    'location' => [
        'outlet_not_found' => 'Outlet not found.',
        'city_mismatch' => 'The city must match the selected outlet.',
        'province_mismatch' => 'The province must match the selected city.',
        'country_mismatch' => 'The country must match the selected province.',
    ],

    'donatur' => [
        'type_inactive' => 'Donor type not found or inactive.',  // BR-DNT-01
        'business_field_required' => 'Business field is required for an entrepreneur occupation.',  // BR-DNT-09 / BR-MHK
        'category_inactive' => 'Donor category not found or inactive.',  // BR-DNT-16
        'category_fund_type_cannot_deactivate' => 'This category is used as a fund type for fundraising transactions, so it cannot be deactivated.',  // BR-DNT-24
    ],

    'payment_method' => [
        'cash_cannot_deactivate' => 'The Cash method is used by every Zisco transaction, so it cannot be deactivated.',  // BR-PHM-03
    ],

    'receiving_account' => [
        'unit_out_of_scope' => 'This unit is outside your access scope.',  // BR-PHM-01/03
        'payment_method_invalid' => 'The payment method must be non-cash and active.',  // BR-PHM-01/03
    ],

    'donation_transaction' => [
        'choose_unit' => 'Choose the owning unit, because you have no active assignment.',  // BR-PHM-02
        'unit_out_of_scope' => 'This unit is outside your access scope.',  // BR-PHM-01
        'donatur_invalid' => 'The donor was not found or is outside your access scope.',  // BR-PHM-17
        'campaign_invalid' => 'The campaign is not active or does not belong to a Program of this unit or the units above it.',  // BR-PHM-18
        'fund_type_locked' => 'The fund type follows the category of this campaign\'s Program and cannot be changed.',  // BR-PHM-19
        'fund_type_invalid' => 'Invalid fund type. With a campaign choose Zakat or Restricted Infaq; without a campaign choose Zakat or Unrestricted Infaq.',  // BR-PHM-19
        'payment_method_invalid' => 'The payment method was not found or is inactive.',  // BR-PHM-03
        'cash_without_account' => 'The Cash method does not use a receiving account.',  // BR-PHM-03
        'receiving_account_invalid' => 'Choose an active receiving account with the same method, owned by the transaction unit or a unit above it.',  // BR-PHM-04/22
        'proof_already_attached' => 'A transfer proof is already attached and cannot be replaced.',  // BR-PHM-22, ADR 0003
        'proof_on_cancelled' => 'A cancelled transaction cannot receive a transfer proof.',  // BR-PHM-22
        'receipt_on_cancelled' => 'A receipt cannot be printed for a cancelled transaction.',  // §15 CR-C-02
        'invalid_filter' => 'Unknown value for filter :filter.',
        // Financial Verification (BR-PHM-25)
        'verify_not_found' => 'Transaction not found or outside your verification scope.',
        'verify_own_transaction' => 'You cannot verify a transaction you recorded yourself.',
        'verify_cancelled' => 'A cancelled transaction cannot be verified.',
        'verify_already_verified' => 'This transaction has already been verified.',
    ],

    'donation_transaction_cancellation' => [
        'already_requested' => 'This transaction still has an undecided cancellation request.',  // §4.6
        'already_cancelled' => 'This transaction has already been cancelled.',  // BR-PHM-26
        'already_decided' => 'This cancellation request has already been decided.',  // BR-PHM-27
        'own_request' => 'You cannot decide a cancellation request you submitted yourself.',  // BR-PHM-27
    ],

    'zisco_container' => [
        'unit_out_of_scope' => 'This unit is outside your access scope.',  // BR-PHM-01
        'unit_required' => 'You have no active assignment. Choose the owning unit.',  // BR-PHM-02
        'donatur_out_of_scope' => 'The donor was not found or is outside your access scope.',  // BR-PHM-05
        'kotak_amal_individual' => 'A Charity Box can only be placed with a donor whose type is not Individual.',  // BR-PHM-05
        'collector_not_in_unit' => 'The regular collector must be an Amil with an active assignment in the owning unit or a unit below it.',  // BR-PHM-11/13
        'not_active' => 'This container is no longer active, so it cannot be changed and its status cannot return to Active.',  // BR-PHM-07
    ],

    'pickup_schedule' => [
        'unit_out_of_scope' => 'This unit is outside your access scope.',  // BR-PHM-01
        'container_out_of_scope' => 'The container was not found or is outside your access scope.',  // BR-PHM-01
        'container_not_active' => 'Only active containers can be scheduled.',  // BR-PHM-12
        'open_schedule_exists' => 'This container already has an open schedule. Change that schedule\'s date instead of creating a new one.',  // BR-PHM-12
        'not_open' => 'This schedule is already completed or postponed, so it cannot be changed.',  // BR-PHM-13
        'collector_not_in_unit' => 'The collector must be an Amil with an active assignment in the container\'s owning unit or a unit below it.',  // BR-PHM-13
    ],

    'pickup_result' => [
        'already_recorded' => 'The result of this schedule has already been recorded. A schedule can only be completed once.',  // BR-PHM-15
        'collector_changed' => 'The collector of this schedule has been changed, so you can no longer record its result.',  // BR-PHM-14
        'collector_required' => 'This schedule has no collector yet. Choose the collector who did the pickup.',  // BR-PHM-14
        'collector_not_in_unit' => 'The collector must be an Amil with an active assignment in the container\'s owning unit or a unit below it.',  // BR-PHM-13
        'collector_self_only' => 'A collector can only record a result in their own name.',  // BR-PHM-14
    ],

    'pickup_correction' => [
        'not_completed' => 'A correction can only be recorded for a completed schedule.',  // BR-PHM-28
        'counted_transaction_exists' => 'This schedule still has a transaction that is not cancelled. Request cancellation of the old transaction and wait for approval before recording a correction.',  // BR-PHM-28
    ],

    'assignment' => [
        'no_membership' => 'The Amil does not have an active membership yet.',  // BR-MEM-06
        'position_not_eligible' => 'This position is not allowed for the target organization unit level.',  // BR-POS-04
        'ends_before_starts' => 'The end date cannot be earlier than the start date.',  // BR-ASG-09
        'ended_cannot_be_primary' => 'An ended assignment cannot be set as primary.',
        'duplicate_active_in_unit' => 'The Amil already has an active assignment in this unit.',  // BR-ASG-03
        'ended_for_attendance' => 'This assignment has ended and cannot be used for attendance.',  // AC-ATT-02
        'context_invalid' => 'Assignment not found, not yours, or inactive.',
    ],

    'employment' => [
        'active_exists' => 'This Amil already has an active employment — end it before creating a new one.',  // BR-EMP-06
    ],

    'membership' => [
        'already_exists' => 'This Amil already has a membership.',  // BR-MEM-01
    ],

    'leave' => [
        'end_before_start' => 'The end date cannot be earlier than the start date.',
        'processed_cannot_delete' => 'A processed leave request cannot be deleted.',  // BR-LEAVE-05
        'already_processed' => 'This leave request has already been processed.',  // BR-LEAVE-05
    ],

    'upload' => [
        'avatar_not_image' => 'The profile photo file cannot be processed as an image.',
    ],

    'organization_unit' => [
        'parent_required' => 'A unit of type :type must have a parent.',  // BR-ORG-02/03/04
        'parent_type_invalid' => 'A unit of type :type must have a parent of one of these types: :allowed.',  // BR-ORG-11/12
        'no_parent_allowed' => 'none (this unit must be a root)',
        'column_required' => ':column is required for a unit of type :type.',
        'column_forbidden' => ':column must be empty for a unit of type :type.',
        'name_taken' => 'Organization unit name ":name" is already used.',
        'code_taken' => 'Organization unit code ":code" is already used.',
        'self_parent' => 'A unit cannot be its own parent.',
        'circular' => 'The new parent creates a circular hierarchy.',
    ],

    'disbursement' => [
        'only_approved_can_disburse' => 'Only approved disbursement requests can be marked as disbursed.',
        'not_in_approval' => 'This disbursement request is no longer in the approval process.',
        'not_approver' => 'You are not the approver for the current stage of this disbursement request.',
        'edit_locked' => 'A disbursement request can only be edited before any approver decision.',  // BR-PRG-14
        'no_unit' => 'You do not have an active organization unit, so you cannot submit a disbursement request.',
        'choose_unit' => 'Choose the submitting organization unit (you are registered in more than one unit).',
        'unit_not_owned' => 'The submitting unit must be one of your own organization units.',
    ],

    'role' => [
        'super_admin_update' => 'The super-admin role cannot be changed.',
        'super_admin_delete' => 'The super-admin role cannot be deleted.',
        'in_use' => 'The role is still used by other users; revoke all its assignments first.',
    ],

    'user' => [
        'cannot_delete_self' => 'Users cannot delete their own account.',
        'linked_to_amil' => 'This user is still linked to an Amil record and cannot be deleted.',
    ],

    'user_access' => [
        'outside_own_scope' => 'You cannot grant an access scope outside your own scope.',
        'all_level_without_unit' => 'Access level ALL must not include an organization unit.',  // BR-ACC-04
        'unit_required' => 'Organization unit is required for this access level.',
        'unit_type_invalid' => 'The organization unit must be of type :types for access level :level.',
    ],

];
