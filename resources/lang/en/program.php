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

];
