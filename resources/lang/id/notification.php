<?php

return [

    'whatsapp' => [
        'test_message' => 'Tes notifikasi WhatsApp dari :app. Jika pesan ini diterima, koneksi WhatsApp sistem berjalan normal.',
    ],

    'inbox' => [
        'entity' => 'Notifikasi',
        'subtitle' => 'Pemberitahuan untuk Anda',
        'bell_title' => 'Notifikasi',
        'mark_all_read' => 'Tandai semua dibaca',
        'view_all' => 'Lihat semua',
        'empty' => 'Belum ada notifikasi.',
        'unread_only' => 'Hanya yang belum dibaca',
        'all_marked_read' => 'Semua notifikasi ditandai dibaca.',
        'mark_read_failed' => 'Gagal menandai notifikasi dibaca.',
        'time_column' => 'Waktu',
        'message_column' => 'Pesan',
        'status_column' => 'Status',
        'status_unread' => 'Belum dibaca',
        'status_read' => 'Dibaca',
    ],

    'leave' => [
        'submitted_title' => 'Pengajuan cuti baru',
        'submitted_body' => ':amil mengajukan :type pada :start s.d. :end.',
        'approved_title' => 'Cuti disetujui',
        'approved_body' => 'Pengajuan :type Anda pada :start s.d. :end disetujui oleh :approver.',
        'rejected_title' => 'Cuti ditolak',
        'rejected_body' => 'Pengajuan :type Anda pada :start s.d. :end ditolak oleh :approver. Alasan: :reason',
    ],

    'disbursement' => [
        'approval_requested_title' => 'SPP menunggu persetujuan',
        'approval_requested_body' => 'SPP :code sebesar :amount menunggu persetujuan Anda.',
        'rejected_title' => 'SPP ditolak',
        'rejected_body' => 'SPP :code sebesar :amount ditolak. Catatan: :note',
        'approved_title' => 'SPP disetujui',
        'approved_body' => 'SPP :code sebesar :amount sudah disetujui di semua tahap dan siap dicairkan.',
        'disbursed_title' => 'SPP dicairkan',
        'disbursed_body' => 'SPP :code sebesar :amount sudah dicairkan pada :date.',
    ],

    'pickup_schedule' => [
        'assigned_title' => 'Tugas Penjemputan baru',
        'assigned_body' => 'Anda ditugaskan menjemput :container :code pada :date.',
    ],

];
