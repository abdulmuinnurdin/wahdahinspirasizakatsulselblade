<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Master Data Module Strings
    |--------------------------------------------------------------------------
    |
    | Dikelompokkan per sub-array sesuai modul (countries, provinces, cities,
    | outlets, organization_units). Key wajib 1:1 sama dengan
    | resources/lang/en/master-data.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'countries' => [
        'entity' => 'Negara',
        'subtitle' => 'Data master negara',
    ],

    'provinces' => [
        'entity' => 'Provinsi',
        'subtitle' => 'Data master provinsi',
    ],

    'cities' => [
        'entity' => 'Kota',
        'subtitle' => 'Data master kota/kabupaten',
    ],

    'outlets' => [
        'entity' => 'Gerai',
        'subtitle' => 'Data master gerai/outlet',
    ],

    'organization_units' => [
        'entity' => 'Unit Organisasi',
        'subtitle' => 'Struktur organisasi: :global, :countries, :provinces, :cities, :outlets',
        'unit_type_global' => 'Pusat (Global)',
        'unit_types' => [
            'global' => 'Pusat (Global)',
            'country' => 'Negara',
            'province' => 'Provinsi',
            'city' => 'Kota',
            'outlet' => 'Gerai',
        ],
        'logo_label' => 'Logo Organisasi',
        'logo_hint' => 'Opsional. Simpan setelah unit organisasi dibuat, lalu unggah logo.',
        'change_logo' => 'Ganti Logo',
        'remove_logo' => 'Hapus Logo',
        'remove_logo_confirm' => 'Yakin Hapus?',
        'logo_updated' => 'Logo berhasil diperbarui.',
        'logo_removed' => 'Logo berhasil dihapus.',
        'logo_upload_failed' => 'Gagal mengunggah logo.',
        'logo_remove_failed' => 'Gagal menghapus logo.',
    ],

    'positions' => [
        'entity' => 'Jabatan',
        'subtitle' => 'Data master jabatan/amanah',
        'eligibility_label' => 'Level Unit yang Diizinkan',
        'eligibility_hint' => 'Kosongkan semua agar jabatan ini bisa dipakai di semua level unit organisasi.',
        'eligibility_all_levels' => 'Semua level',
    ],

    'employment_types' => [
        'entity' => 'Jenis Hubungan Kerja',
        'subtitle' => 'Data master jenis hubungan kerja',
    ],

    'education_levels' => [
        'entity' => 'Tingkat Pendidikan',
        'subtitle' => 'Data master tingkat pendidikan',
        'sort_order_column' => 'Urutan',
    ],

    'document_types' => [
        'entity' => 'Jenis Dokumen',
        'subtitle' => 'Data master jenis dokumen',
    ],

    'donatur_types' => [
        'entity' => 'Jenis Donatur',
        'subtitle' => 'Data master jenis donatur (Individu/Institusi)',
    ],

    'donatur_categories' => [
        'entity' => 'Kategori Donatur',
        'subtitle' => 'Data master kategori donatur (Zakat, Infaq Tidak Terikat, Infaq Terikat)',
    ],

    'occupations' => [
        'entity' => 'Pekerjaan',
        'subtitle' => 'Data master pekerjaan donatur',
        'is_entrepreneur_column' => 'Pengusaha?',
        'is_entrepreneur_hint' => 'Centang jika pekerjaan ini tergolong pengusaha/wirausaha (mewajibkan Bidang Usaha di form Donatur).',
    ],

    'business_fields' => [
        'entity' => 'Bidang Usaha',
        'subtitle' => 'Data master bidang usaha donatur',
    ],

    'payment_methods' => [
        'entity' => 'Metode Pembayaran',
        'subtitle' => 'Data master cara dana diterima: Tunai, E-Wallet/QRIS, dan Transfer Bank',
        'group_column' => 'Grup',
        'group_placeholder' => 'Pilih grup',
        'group_locked_hint' => 'Grup tidak dapat diubah setelah disimpan.',
        'cash_locked_hint' => 'Tunai dipakai setiap transaksi Zisco, sehingga tidak dapat dinonaktifkan.',
        'filter_all_groups' => 'Semua grup',
        'groups' => [
            'cash' => 'Tunai',
            'ewallet_qris' => 'E-Wallet/QRIS',
            'bank_transfer' => 'Transfer Bank',
        ],
    ],

    'receiving_accounts' => [
        'entity' => 'Rekening Penerimaan',
        'subtitle' => 'Rekening bank atau akun merchant milik unit, tempat dana non-tunai masuk',
        'payment_method_column' => 'Metode',
        'account_number_column' => 'No. Rekening / ID Merchant',
        'account_name_column' => 'Atas Nama',
        'unit_column' => 'Unit Pemilik',
        'locked_hint' => 'Metode dan unit pemilik tidak dapat diubah setelah disimpan. Jika salah, nonaktifkan lalu buat rekening baru.',
        'filter_all_methods' => 'Semua metode',
    ],

    'program_clusters' => [
        'entity' => 'Klaster Program',
        'subtitle' => 'Data master klaster program',
    ],

    'program_fields' => [
        'entity' => 'Bidang Program',
        'subtitle' => 'Data master bidang program',
    ],

    'asnaf_categories' => [
        'entity' => 'Kategori Asnaf',
        'subtitle' => 'Data master kategori asnaf (8 golongan penerima zakat)',
    ],

    'fund_sources' => [
        'entity' => 'Sumber Dana',
        'subtitle' => 'Data master sumber dana penyaluran',
    ],

    'distribution_types' => [
        'entity' => 'Jenis Penyaluran',
        'subtitle' => 'Data master identifikasi/jenis penyaluran',
    ],

];
