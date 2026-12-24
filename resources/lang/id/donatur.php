<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Donatur Module Strings
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/en/donatur.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'menu' => 'Donatur',

    'donaturs' => [
        'entity' => 'Donatur',
        'subtitle' => 'Data donatur',
    ],

    'add_label' => 'Tambah Donatur',
    'create_subtitle' => 'Tambah data donatur baru',
    'card_main_data' => 'Data Utama',
    'card_identity_data' => 'Data Identitas',
    'card_occupation_data' => 'Data Pekerjaan',
    'card_upload_data' => 'Data Unggahan',

    'wizard_step_main' => 'Data Utama',
    'wizard_step_location' => 'Data Lokasi',
    'wizard_step_identity' => 'Data Identitas',
    'wizard_step_occupation' => 'Data Pekerjaan',
    'wizard_step_upload' => 'Data Unggahan',
    'created_continue_hint' => 'Data Donatur berhasil disimpan. Lanjutkan unggah foto/dokumen di bawah, lalu klik Kembali ke Daftar.',
    'status_active' => 'Aktif',
    'status_inactive' => 'Nonaktif',
    'status_blocked' => 'Diblokir',
    'activate_action' => 'Aktifkan',
    'deactivate_action' => 'Nonaktifkan',
    'block_action' => 'Blokir',

    'donatur_code_column' => 'Kode Donatur',
    'donatur_type_column' => 'Jenis Donatur',
    'category_column' => 'Kategori Donatur',
    'category_required' => 'Pilih minimal satu Kategori Donatur.',
    'category_inactive_suffix' => 'nonaktif',
    'category_auto' => 'otomatis',
    'category_auto_hint' => 'Ditambahkan otomatis dari transaksi donasi',
    'category_none' => 'Belum ada kategori',
    'all_categories' => 'Semua Kategori',
    'address_column' => 'Alamat',
    'phone_column' => 'No. HP',
    'country_column' => 'Negara',
    'province_column' => 'Provinsi',
    'city_column' => 'Kota',
    'outlet_column' => 'Gerai',
    'latitude_column' => 'Lintang',
    'longitude_column' => 'Bujur',
    'home_photo_column' => 'Foto Rumah/Lokasi',
    'gender_column' => 'Jenis Kelamin',
    'gender_male' => 'Laki-laki',
    'gender_female' => 'Perempuan',
    'birth_place_column' => 'Tempat Lahir',
    'birth_date_column' => 'Tanggal Lahir',
    'nik_column' => 'NIK',
    'npwp_column' => 'NPWP',
    'npwz_column' => 'NPWZ',
    'ktp_photo_column' => 'Foto KTP',
    'kk_photo_column' => 'Foto KK',
    'wiz_information_source_column' => 'Sumber Informasi WIZ',
    'occupation_column' => 'Pekerjaan',
    'company_name_column' => 'Nama Perusahaan',
    'job_title_column' => 'Jabatan',
    'business_field_column' => 'Bidang Usaha',
    'income_column' => 'Penghasilan',
    'education_level_column' => 'Pendidikan',

    'occupation_search_placeholder' => 'Ketik untuk cari pekerjaan...',
    'occupation_add_new' => 'Tambah ":name" sebagai pekerjaan baru',
    'occupation_added' => 'Pekerjaan baru berhasil ditambahkan.',
    'upload_after_save_hint' => 'Simpan data Donatur terlebih dahulu sebelum mengunggah foto/dokumen.',
    'upload_label' => 'Unggah',
    'download_label' => 'Unduh',
    'view_file_label' => 'Lihat Berkas',
    'no_file_label' => 'Belum ada berkas',
    'photo_uploaded' => 'Berkas berhasil diunggah.',
    'photo_upload_failed' => 'Gagal mengunggah berkas.',

    // Tab Detail Donatur (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-07).
    'profile_tab' => 'Profil',
    'donations_tab' => 'Donasi',
    'donations_title' => 'Riwayat Donasi',
    'donations_hint' => 'Transaksi Program dan Transaksi Zisco dari Pundi Sedekah milik Donatur ini, dalam cakupan unit Anda. Isi Kotak Amal yang dititipkan di Donatur ini tidak dihitung sebagai donasinya dan tidak tampil di sini (lihat History Kotak Amal).',
    'donation_source_column' => 'Sumber',
    'containers_tab' => 'Pundi & Kotak Amal',
    'containers_title' => 'Pundi Sedekah & Kotak Amal',
    'containers_hint' => 'Pundi Sedekah milik Donatur ini dan Kotak Amal yang dititipkan di lokasinya, dalam cakupan unit Anda.',

];
