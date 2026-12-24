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

    // Transaction cancellation requests (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10).
    'donation_transaction_cancellation' => [
        'requested_title' => 'Transaction cancellation request',
        'requested_body' => 'Cancellation requested for transaction :number of :amount. Reason: :text',
        'approved_title' => 'Cancellation request approved',
        'approved_body' => 'The cancellation request for transaction :number of :amount was approved. Note: :text',
        'approved_body_without_note' => 'The cancellation request for transaction :number of :amount was approved.',
        'rejected_title' => 'Cancellation request rejected',
        'rejected_body' => 'The cancellation request for transaction :number of :amount was rejected. Note: :text',
    ],

    'disbursement' => [
        'approval_requested_title' => 'Disbursement request awaiting approval',
        'approval_requested_body' => 'Disbursement request :code for :amount is awaiting your approval.',
        'rejected_title' => 'Disbursement request rejected',
        'rejected_body' => 'Disbursement request :code for :amount was rejected. Note: :note',
        'approved_title' => 'Disbursement request approved',
        'approved_body' => 'Disbursement request :code for :amount was approved at every level and is ready to disburse.',
        'disbursed_title' => 'Disbursement request paid out',
        'disbursed_body' => 'Disbursement request :code for :amount was paid out on :date.',
    ],

    'pickup_schedule' => [
        'assigned_title' => 'New pickup assignment',
        'assigned_body' => 'You are assigned to collect :container :code on :date.',
        'morning_digest_title' => "Today's pickup summary",
        'morning_digest_body' => 'Today (:date) you have :today pickup schedule(s) and :overdue overdue schedule(s).',
    ],

];
