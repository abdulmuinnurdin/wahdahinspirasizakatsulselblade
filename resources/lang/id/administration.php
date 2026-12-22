<?php

return [

    'menu' => 'Administrasi',

    'audit_logs' => [
        'entity' => 'Jejak Audit',
        'subtitle' => 'Riwayat perubahan data sensitif — siapa, apa, kapan',
        'actor_column' => 'Pelaku',
        'subject_column' => 'Subjek',
        'event_column' => 'Peristiwa',
        'auditable_type_column' => 'Modul',
        'organization_unit_column' => 'Organisasi',
        'reason_column' => 'Alasan',
        'old_values_column' => 'Nilai Sebelum',
        'new_values_column' => 'Nilai Sesudah',
        'created_at_column' => 'Waktu',
        'filter_search_placeholder' => 'Cari nama pelaku/subjek atau ID',
        'filter_event_placeholder' => 'Saring peristiwa (mis. amil.created)',
        'filter_date_from' => 'Dari Tanggal',
        'filter_date_to' => 'Sampai Tanggal',
        'detail_label' => 'Detail',
        'sensitive_changes_column' => 'Data Sensitif (nilai tidak ditampilkan)',
        'sensitive_filled' => ':field pada ID :id telah diisi oleh :actor',
        'sensitive_changed' => ':field pada ID :id telah diubah oleh :actor',
        'system_actor' => 'Sistem',
        'deleted_marker' => '(dihapus)',
        'sensitive_fields' => [
            'nik' => 'NIK',
            'npwp' => 'NPWP',
            'no_kk' => 'No. KK',
            'phone' => 'Telepon',
            'whatsapp_number' => 'Nomor WhatsApp',
            'email' => 'Email',
        ],
    ],

];
