<?php

return [

    'menu' => 'Administration',

    'audit_logs' => [
        'entity' => 'Audit Trail',
        'subtitle' => 'History of sensitive data changes — who, what, when',
        'actor_column' => 'Actor',
        'subject_column' => 'Subject',
        'event_column' => 'Event',
        'auditable_type_column' => 'Module',
        'organization_unit_column' => 'Organization',
        'reason_column' => 'Reason',
        'old_values_column' => 'Old Values',
        'new_values_column' => 'New Values',
        'created_at_column' => 'Time',
        'filter_search_placeholder' => 'Search actor/subject name or ID',
        'filter_event_placeholder' => 'Filter event (e.g. amil.created)',
        'filter_date_from' => 'From Date',
        'filter_date_to' => 'To Date',
        'detail_label' => 'Detail',
    ],

];
