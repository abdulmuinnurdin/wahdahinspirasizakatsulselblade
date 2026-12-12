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
        'subtitle' => 'Master data negara',
    ],

    'provinces' => [
        'entity' => 'Provinsi',
        'subtitle' => 'Master data provinsi',
    ],

    'cities' => [
        'entity' => 'Kota',
        'subtitle' => 'Master data kota/kabupaten',
    ],

    'outlets' => [
        'entity' => 'Outlet',
        'subtitle' => 'Master data gerai/outlet',
    ],

    'organization_units' => [
        'entity' => 'Unit Organisasi',
        'subtitle' => 'Struktur organisasi: :global, :countries, :provinces, :cities, :outlets',
        'unit_type_global' => 'Pusat (Global)',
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
        'subtitle' => 'Master data jabatan/amanah',
        'eligibility_label' => 'Eligibility Level Unit',
        'eligibility_hint' => 'Kosongkan semua agar jabatan ini bisa dipakai di semua level unit organisasi.',
        'eligibility_all_levels' => 'Semua level',
    ],

    'employment_types' => [
        'entity' => 'Jenis Hubungan Kerja',
        'subtitle' => 'Master data jenis hubungan kerja',
    ],

    'education_levels' => [
        'entity' => 'Tingkat Pendidikan',
        'subtitle' => 'Master data tingkat pendidikan',
        'sort_order_column' => 'Urutan',
    ],

    'document_types' => [
        'entity' => 'Jenis Dokumen',
        'subtitle' => 'Master data jenis dokumen',
    ],

    'donatur_types' => [
        'entity' => 'Jenis Donatur',
        'subtitle' => 'Master data jenis donatur (Individu/Institusi)',
    ],

    'occupations' => [
        'entity' => 'Pekerjaan',
        'subtitle' => 'Master data pekerjaan donatur',
        'is_entrepreneur_column' => 'Pengusaha?',
        'is_entrepreneur_hint' => 'Centang jika pekerjaan ini tergolong pengusaha/wirausaha (mewajibkan Bidang Usaha di form Donatur).',
    ],

    'business_fields' => [
        'entity' => 'Bidang Usaha',
        'subtitle' => 'Master data bidang usaha donatur',
    ],

    'program_clusters' => [
        'entity' => 'Klaster Program',
        'subtitle' => 'Master data klaster program',
    ],

    'program_fields' => [
        'entity' => 'Bidang Program',
        'subtitle' => 'Master data bidang program',
    ],

    'asnaf_categories' => [
        'entity' => 'Kategori Asnaf',
        'subtitle' => 'Master data kategori asnaf (8 golongan penerima zakat)',
    ],

    'fund_sources' => [
        'entity' => 'Sumber Dana',
        'subtitle' => 'Master data sumber dana penyaluran',
    ],

    'distribution_types' => [
        'entity' => 'Jenis Penyaluran',
        'subtitle' => 'Master data identifikasi/jenis penyaluran',
    ],

];
