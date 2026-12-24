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

    // Pengajuan Batal transaksi (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10).
    'donation_transaction_cancellation' => [
        'requested_title' => 'Pengajuan Batal transaksi',
        'requested_body' => 'Transaksi :number sebesar :amount diajukan batal. Alasan: :text',
        'approved_title' => 'Pengajuan Batal disetujui',
        'approved_body' => 'Pengajuan Batal transaksi :number sebesar :amount disetujui. Catatan: :text',
        'approved_body_without_note' => 'Pengajuan Batal transaksi :number sebesar :amount disetujui.',
        'rejected_title' => 'Pengajuan Batal ditolak',
        'rejected_body' => 'Pengajuan Batal transaksi :number sebesar :amount ditolak. Catatan: :text',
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
        'morning_digest_title' => 'Ringkasan Penjemputan hari ini',
        'morning_digest_body' => 'Hari ini (:date) Anda punya :today jadwal penjemputan dan :overdue jadwal Terlambat.',
    ],

];
