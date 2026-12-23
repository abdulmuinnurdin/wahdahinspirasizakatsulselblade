<?php

return [

    'menu' => 'SDM',

    'leave_types' => [
        'entity' => 'Jenis Cuti',
        'subtitle' => 'Master data jenis cuti',
    ],

    'leave_requests' => [
        'entity' => 'Pengajuan Cuti',
        'subtitle' => 'Pengajuan dan persetujuan cuti Amil',
        'amil_column' => 'Amil',
        'leave_type_column' => 'Jenis Cuti',
        'amil_id_label' => 'ID Amil',
        'leave_type_id_label' => 'ID Jenis Cuti',
        'start_date_column' => 'Mulai',
        'end_date_column' => 'Selesai',
        'status_column' => 'Status',
        'reason_column' => 'Alasan',
        'rejection_reason_column' => 'Alasan Tolak',
        'approve_action' => 'Setujui',
        'reject_action' => 'Tolak',
        'rejection_reason_placeholder' => 'Alasan menolak pengajuan ini',
        'status_pending' => 'Menunggu',
        'status_approved' => 'Disetujui',
        'status_rejected' => 'Ditolak',
    ],

    'attendances' => [
        'entity' => 'Absensi',
        'subtitle' => 'Catatan kehadiran harian Amil',
        'assignment_column' => 'Amanah',
        'assignment_id_label' => 'ID Amanah',
        'date_column' => 'Tanggal',
        'check_in_column' => 'Jam Masuk',
        'check_out_column' => 'Jam Pulang',
        'status_column' => 'Status',
        'note_column' => 'Keterangan',
        'check_in_action' => 'Absen Masuk',
        'check_out_action' => 'Absen Pulang',
        'assignment_select_placeholder' => 'Pilih amanah aktif',
        'status_hadir' => 'Hadir',
        'status_izin' => 'Izin',
        'status_sakit' => 'Sakit',
        'status_alpha' => 'Alpa',
    ],

    'expiry_reminder' => [
        'subject' => 'Pengingat: data Anda akan kadaluarsa',
        'digest_subject' => 'Rekap data yang akan kadaluarsa',
        'digest_body' => ':count data akan kadaluarsa pada :date. Lihat email untuk rinciannya.',
        'body' => ':item (:source) akan kadaluarsa pada :date.',
        'source_employment' => 'Kontrak Kerja',
        'source_certification' => 'Sertifikasi',
        'source_training' => 'Pelatihan',
        'source_document' => 'Dokumen',
    ],

];
