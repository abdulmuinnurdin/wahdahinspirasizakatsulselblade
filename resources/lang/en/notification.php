<?php

return [

    'whatsapp' => [
        'test_message' => 'WhatsApp notification test from :app. If you received this message, the system WhatsApp connection is working.',
    ],

    'inbox' => [
        'entity' => 'Notifications',
        'subtitle' => 'Updates for you',
        'bell_title' => 'Notifications',
        'mark_all_read' => 'Mark all as read',
        'view_all' => 'View all',
        'empty' => 'No notifications yet.',
        'unread_only' => 'Unread only',
        'all_marked_read' => 'All notifications marked as read.',
        'mark_read_failed' => 'Failed to mark notification as read.',
        'time_column' => 'Time',
        'message_column' => 'Message',
        'status_column' => 'Status',
        'status_unread' => 'Unread',
        'status_read' => 'Read',
    ],

    'leave' => [
        'submitted_title' => 'New leave request',
        'submitted_body' => ':amil requested :type from :start to :end.',
        'approved_title' => 'Leave approved',
        'approved_body' => 'Your :type request from :start to :end was approved by :approver.',
        'rejected_title' => 'Leave rejected',
        'rejected_body' => 'Your :type request from :start to :end was rejected by :approver. Reason: :reason',
    ],

];
