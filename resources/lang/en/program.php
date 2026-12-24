<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Program Module Strings
    |--------------------------------------------------------------------------
    |
    | Key must be 1:1 identical to resources/lang/id/program.php per
    | ./.claude/skills/msd-laravel-i18n/SKILL.md section 2.
    |
    */

    'menu_group' => 'Program',

    'annual_goals' => [
        'entity' => 'Annual Goals',
        'subtitle' => 'Yearly target that parents Programs',
        'menu' => 'Annual Goals',
    ],

    'annual_goals_status_draft' => 'Draft',
    'annual_goals_status_active' => 'Active',
    'annual_goals_status_closed' => 'Closed',
    'annual_goals_select_year_first' => 'Select a year to show Annual Goals.',
    'annual_goals_no_goal_for_year' => 'No Annual Goal for this year yet.',

    'programs' => [
        'entity' => 'Program',
        'subtitle' => 'List of work Programs per Organization Unit',
        'menu' => 'Program List',
    ],

    'campaigns' => [
        'entity' => 'Campaign',
        'subtitle' => 'Campaigns/activities under a Program',
        'menu' => 'Campaigns',
    ],

    'campaigns_status_planned' => 'Planned',
    'campaigns_status_ongoing' => 'Ongoing',
    'campaigns_status_completed' => 'Completed',
    'campaigns_status_cancelled' => 'Cancelled',
    'campaigns_start_date' => 'Start Date',
    'campaigns_end_date' => 'End Date',
    'campaigns_period' => 'Period',
    'campaigns_filter_program' => 'Filter by Program',
    'campaigns_search' => 'Search campaign name...',

    'disbursements' => [
        'entity' => 'Disbursement Request',
        'subtitle' => 'Activity fund disbursement requests & tiered approval',
        'menu' => 'Disbursements & Approval',
    ],

    'disbursements_tab_awaiting_me' => 'Awaiting Me',
    'disbursements_tab_submitted' => 'Submitted',
    'disbursements_tab_approved' => 'Approved',
    'disbursements_tab_rejected' => 'Rejected',
    'disbursements_tab_disbursed' => 'Disbursed',
    'disbursements_tab_all' => 'All',
    'disbursements_status_submitted' => 'Submitted',
    'disbursements_status_in_review' => 'In Review',
    'disbursements_status_approved' => 'Approved',
    'disbursements_status_rejected' => 'Rejected',
    'disbursements_status_disbursed' => 'Disbursed',
    'disbursements_campaign' => 'Activity',
    'disbursements_submitter_unit' => 'Submitting Unit',
    'disbursements_submitter_unit_hint' => 'Filled automatically from your organization unit.',
    'disbursements_no_unit' => 'You are not registered in any organization unit, so you cannot submit a disbursement request yet.',
    'disbursements_activity_date' => 'Activity Date',
    'disbursements_mustahik_count' => 'Number of Mustahik',
    'disbursements_pm_count' => 'Number of Beneficiaries',
    'disbursements_requested_amount' => 'Requested Amount',
    'disbursements_notes' => 'Notes',
    'disbursements_current_tier' => 'Approval Stage',
    'disbursements_search' => 'Search request code...',
    'disbursements_detail' => 'Detail',
    'disbursements_approve' => 'Approve',
    'disbursements_reject' => 'Reject',
    'disbursements_disburse' => 'Mark as Disbursed',
    'disbursements_decision_note' => 'Decision Note',
    'disbursements_reject_note_required' => 'A rejection reason is required.',
    'disbursements_disbursed_at' => 'Disbursement Date',
    'disbursements_submitted_by' => 'Submitted By',
    'disbursements_disbursed_by' => 'Disbursed By',
    'disbursements_approval_history' => 'Approval History',
    'disbursements_tier' => 'Stage',
    'disbursements_approver' => 'Approver',
    'disbursements_decision' => 'Decision',
    'disbursements_decided_at' => 'Time',
    'disbursements_decision_pending' => 'Pending',
    'disbursements_decision_approved' => 'Approved',
    'disbursements_decision_rejected' => 'Rejected',
    'disbursements_decision_superseded' => 'Superseded',
    'disbursements_approved_toast' => 'Request approved.',
    'disbursements_rejected_toast' => 'Request rejected.',
    'disbursements_disbursed_toast' => 'Request marked as disbursed.',
    'disbursements_action_failed' => 'Action failed.',

    'monitoring' => [
        'entity' => 'Program Dashboard',
        'subtitle' => 'Monitor submitted, approved and disbursed funds per Program and Campaign',
        'menu' => 'Program Dashboard',
    ],

    'monitoring_all' => 'All',
    'monitoring_unit_hint' => 'Includes all units below it.',
    'monitoring_per_program' => 'Breakdown per Program',
    'monitoring_program_campaign' => 'Program / Campaign',
    'monitoring_donation' => 'Total Donations Received',
    'monitoring_submitted' => 'Total Funds Submitted',
    'monitoring_approved' => 'Total Funds Approved',
    'monitoring_disbursed' => 'Total Funds Disbursed',
    'monitoring_distribution' => '% Distributed',
    'monitoring_goal_achievement' => '% of Annual Goal',
    'monitoring_program_count' => 'Across :count Programs',
    'monitoring_goal_target' => 'Of target :amount',
    'monitoring_goal_not_selected' => 'Select a year to see goal progress.',
    'monitoring_goal_no_target' => 'This Annual Goal has no target amount.',
    'monitoring_distribution_note' => 'Disbursed compared to donations received',
    'monitoring_donation_pending' => 'Waiting for the Donation Transaction module',
    'monitoring_donation_notice' => 'The Donation Transaction module is not available yet, so Total Donations Received is still 0 and % Distributed cannot be calculated.',
    'monitoring_no_campaign' => 'This Program has no campaigns yet.',
    'monitoring_toggle_campaigns' => 'Show/hide campaigns',
    'monitoring_definition' => 'Submitted = all disbursement requests, including rejected ones. Approved = requests approved or disbursed. Disbursed = requests marked as disbursed. Goal progress = Disbursed compared to the Annual Goal target amount. Figures only cover Programs within your access scope.',

    // FR-PRG-11 (docs/prd/feature/16-program-management.md §14)
    'donatur_category_hint' => 'Donors who transact in this Program automatically get this category.',
];
