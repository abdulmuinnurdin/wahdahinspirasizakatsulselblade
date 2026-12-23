<?php

return [

    'menu' => 'HR',

    'leave_types' => [
        'entity' => 'Leave Type',
        'subtitle' => 'Leave type master data',
    ],

    'leave_requests' => [
        'entity' => 'Leave Request',
        'subtitle' => 'Amil leave requests and approvals',
        'amil_column' => 'Amil',
        'leave_type_column' => 'Leave Type',
        'amil_id_label' => 'Amil ID',
        'leave_type_id_label' => 'Leave Type ID',
        'start_date_column' => 'Start',
        'end_date_column' => 'End',
        'status_column' => 'Status',
        'reason_column' => 'Reason',
        'rejection_reason_column' => 'Rejection Reason',
        'approve_action' => 'Approve',
        'reject_action' => 'Reject',
        'rejection_reason_placeholder' => 'Reason for rejecting this request',
        'status_pending' => 'Pending',
        'status_approved' => 'Approved',
        'status_rejected' => 'Rejected',
    ],

    'attendances' => [
        'entity' => 'Attendance',
        'subtitle' => 'Amil daily attendance records',
        'assignment_column' => 'Assignment',
        'assignment_id_label' => 'Assignment ID',
        'date_column' => 'Date',
        'check_in_column' => 'Check-in',
        'check_out_column' => 'Check-out',
        'status_column' => 'Status',
        'note_column' => 'Note',
        'check_in_action' => 'Check-in',
        'check_out_action' => 'Check-out',
        'assignment_select_placeholder' => 'Select active assignment',
        'status_hadir' => 'Present',
        'status_izin' => 'Leave',
        'status_sakit' => 'Sick',
        'status_alpha' => 'Absent',
    ],

    'expiry_reminder' => [
        'subject' => 'Reminder: your data is about to expire',
        'digest_subject' => 'Digest of data about to expire',
        'digest_body' => ':count items will expire on :date. See the email for details.',
        'body' => ':item (:source) will expire on :date.',
        'source_employment' => 'Employment Contract',
        'source_certification' => 'Certification',
        'source_training' => 'Training',
        'source_document' => 'Document',
    ],

];
