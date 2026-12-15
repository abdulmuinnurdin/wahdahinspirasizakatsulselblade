<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Program Module Strings
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/en/program.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'menu_group' => 'Program',

    'annual_goals' => [
        'entity' => 'Target Tahunan',
        'subtitle' => 'Target tahunan yang menjadi induk Program',
        'menu' => 'Target Tahunan',
    ],

    'annual_goals_status_draft' => 'Draf',
    'annual_goals_status_active' => 'Aktif',
    'annual_goals_status_closed' => 'Ditutup',
    'annual_goals_select_year_first' => 'Pilih tahun untuk menampilkan Target Tahunan.',
    'annual_goals_no_goal_for_year' => 'Belum ada Target Tahunan untuk tahun ini.',

    'programs' => [
        'entity' => 'Program',
        'subtitle' => 'Daftar Program kerja per Unit Organisasi',
        'menu' => 'Daftar Program',
    ],

    'campaigns' => [
        'entity' => 'Kampanye',
        'subtitle' => 'Kampanye/Kegiatan di bawah Program',
        'menu' => 'Kampanye',
    ],

    'campaigns_status_planned' => 'Direncanakan',
    'campaigns_status_ongoing' => 'Berjalan',
    'campaigns_status_completed' => 'Selesai',
    'campaigns_status_cancelled' => 'Dibatalkan',
    'campaigns_start_date' => 'Tanggal Mulai',
    'campaigns_end_date' => 'Tanggal Selesai',
    'campaigns_period' => 'Periode',
    'campaigns_filter_program' => 'Filter Program',
    'campaigns_search' => 'Cari nama kampanye...',

    'disbursements' => [
        'entity' => 'SPP',
        'subtitle' => 'Surat Permintaan Pencairan dana kegiatan & persetujuan berjenjang',
        'menu' => 'SPP & Persetujuan',
    ],

    'disbursements_tab_awaiting_me' => 'Menunggu Saya',
    'disbursements_tab_submitted' => 'Diajukan',
    'disbursements_tab_approved' => 'Disetujui',
    'disbursements_tab_rejected' => 'Ditolak',
    'disbursements_tab_disbursed' => 'Dicairkan',
    'disbursements_tab_all' => 'Semua',
    'disbursements_status_submitted' => 'Diajukan',
    'disbursements_status_in_review' => 'Dalam Peninjauan',
    'disbursements_status_approved' => 'Disetujui',
    'disbursements_status_rejected' => 'Ditolak',
    'disbursements_status_disbursed' => 'Dicairkan',
    'disbursements_campaign' => 'Kegiatan',
    'disbursements_submitter_unit' => 'Unit Pengaju',
    'disbursements_submitter_unit_hint' => 'Diisi otomatis dari unit organisasi Anda.',
    'disbursements_no_unit' => 'Anda belum terdaftar di unit organisasi mana pun, sehingga belum bisa mengajukan SPP.',
    'disbursements_activity_date' => 'Tanggal Kegiatan',
    'disbursements_mustahik_count' => 'Jumlah Mustahik',
    'disbursements_pm_count' => 'Jumlah Penerima Manfaat',
    'disbursements_requested_amount' => 'Total Permintaan Dana',
    'disbursements_notes' => 'Catatan',
    'disbursements_current_tier' => 'Tahap Persetujuan',
    'disbursements_search' => 'Cari kode SPP...',
    'disbursements_detail' => 'Detail',
    'disbursements_approve' => 'Setujui',
    'disbursements_reject' => 'Tolak',
    'disbursements_disburse' => 'Tandai Dicairkan',
    'disbursements_decision_note' => 'Catatan Keputusan',
    'disbursements_reject_note_required' => 'Alasan penolakan wajib diisi.',
    'disbursements_disbursed_at' => 'Tanggal Pencairan',
    'disbursements_submitted_by' => 'Diajukan Oleh',
    'disbursements_approval_history' => 'Riwayat Persetujuan',
    'disbursements_tier' => 'Tahap',
    'disbursements_approver' => 'Pemberi Persetujuan',
    'disbursements_decision' => 'Keputusan',
    'disbursements_decided_at' => 'Waktu',
    'disbursements_decision_pending' => 'Menunggu',
    'disbursements_decision_approved' => 'Setuju',
    'disbursements_decision_rejected' => 'Tolak',
    'disbursements_decision_superseded' => 'Digantikan',
    'disbursements_approved_toast' => 'SPP berhasil disetujui.',
    'disbursements_rejected_toast' => 'SPP berhasil ditolak.',
    'disbursements_disbursed_toast' => 'SPP ditandai sudah dicairkan.',
    'disbursements_action_failed' => 'Aksi gagal diproses.',

];
