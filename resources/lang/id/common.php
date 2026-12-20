<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Common UI Strings
    |--------------------------------------------------------------------------
    |
    | Tombol/label/pesan lintas modul (CRUD master data dkk). Key wajib 1:1
    | sama dengan resources/lang/en/common.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'home' => 'Beranda',
    'dashboard' => 'Dasbor',
    'master_data_menu' => 'Data Master',
    'region_menu' => 'Wilayah',
    'nav_heading_main' => 'Navigasi Utama',
    'nav_heading_operation' => 'Navigasi Operasional',

    'add' => 'Tambah :entity',
    'edit' => 'Ubah :entity',
    'edit_with_id' => 'Ubah :entity #:id',
    'detail_with_id' => 'Detail :entity #:id',
    'list' => 'Daftar :entity',

    'save' => 'Simpan',
    'update' => 'Perbarui',
    'cancel_edit' => 'Batal Ubah',
    'next_label' => 'Lanjut',
    'previous_label' => 'Sebelumnya',
    'back_to_list' => 'Kembali ke Daftar',
    'edit_label' => 'Ubah',
    'detail_label' => 'Detail',
    'delete_label' => 'Hapus',
    'activate' => 'Aktifkan',
    'deactivate' => 'Nonaktifkan',
    'active' => 'Aktif',
    'inactive' => 'Nonaktif',

    'id_column' => 'ID',
    'name_column' => 'Nama',
    'email_column' => 'Email',
    'password_column' => 'Kata Sandi',
    'roles_column' => 'Peran',
    'code_column' => 'Kode',
    'status_column' => 'Status',
    'actions_column' => 'Aksi',
    'parent_column' => 'Induk',
    'unit_type_column' => 'Tipe Unit',
    'year_column' => 'Tahun',
    'target_amount_column' => 'Target Dana',
    'description_column' => 'Deskripsi',

    'name_placeholder' => 'Nama :entity',
    'email_placeholder' => 'Alamat email',
    'password_placeholder' => 'Kata sandi',
    'password_update_hint' => 'Kosongkan jika tidak ingin mengubah kata sandi.',
    'code_placeholder' => 'Kode :entity',
    'search_by_name_or_code' => 'Cari nama atau kode...',
    'search_this_page' => 'Cari di halaman ini',
    'select_placeholder' => '-- pilih :entity --',
    'select_loading' => '-- memuat --',
    'select_choose' => '-- Pilih --',
    'select_parent_placeholder' => '-- pilih induk --',
    'no_parent_root' => '-- tanpa induk (root) --',
    'select_unit_type_first' => '-- pilih tipe unit dahulu --',
    'unit_type_required' => 'Tipe Unit wajib dipilih.',
    'select_country_first' => '-- pilih negara dahulu --',
    'select_province_first' => '-- pilih provinsi dahulu --',
    'select_city_first' => '-- pilih kota dahulu --',
    'select_program_cluster_first' => '-- pilih klaster program dahulu --',
    'all_label' => '-- semua --',
    'search_label' => 'Cari',
    'reset_filter_label' => 'Atur Ulang Filter',

    'loading' => 'Memuat data...',
    'processing' => 'Memproses...',
    'no_data' => 'Belum ada data.',
    'date_range_separator' => 's/d',
    'load_failed' => 'Gagal memuat data.',
    'load_entity_failed' => 'Gagal memuat data :entity.',
    'save_failed' => 'Gagal menyimpan data.',
    'status_change_failed' => 'Gagal mengubah status :entity.',
    'entity_activated' => ':entity berhasil diaktifkan.',
    'entity_deactivated' => ':entity berhasil dinonaktifkan.',
    'entity_created' => ':entity berhasil disimpan.',
    'entity_updated' => ':entity berhasil diperbarui.',
    'entity_deleted' => ':entity berhasil dihapus.',
    'delete_failed' => 'Gagal menghapus data.',
    'confirm_delete_label' => 'Yakin Hapus?',
    'close' => 'Tutup',

    'role_name_column' => 'Nama Peran',
    'role_name_placeholder' => 'Nama peran',
    'permissions_saved' => 'Izin akses berhasil disimpan.',
    'permissions_save_failed' => 'Gagal menyimpan izin akses.',

    'search_user_placeholder' => 'Cari nama atau email pengguna...',
    'select_user_first' => '-- pilih pengguna dahulu --',
    'no_user_selected' => 'Pilih pengguna untuk mengelola akses.',
    'assign_label' => 'Tetapkan',
    'revoke_label' => 'Cabut',
    'role_assigned' => 'Peran berhasil ditetapkan.',
    'role_assign_failed' => 'Gagal menetapkan peran.',
    'role_revoked' => 'Peran berhasil dicabut.',
    'role_revoke_failed' => 'Gagal mencabut peran.',
    'roles_label' => 'Peran',
    'no_roles_assigned' => 'Belum ada peran.',
    'select_role_placeholder' => '-- pilih peran --',
    'no_role_badge' => 'Belum ada peran',
    'no_scope_badge' => 'Belum ada cakupan',

    'access_scopes_label' => 'Cakupan Akses',
    'no_access_scopes' => 'Belum ada cakupan akses.',
    'access_level_column' => 'Tingkat Akses',
    'organization_unit_column' => 'Unit Organisasi',
    'starts_at_column' => 'Mulai',
    'ends_at_column' => 'Berakhir',
    'select_access_level_placeholder' => '-- pilih tingkat akses --',
    'select_organization_unit_placeholder' => '-- pilih unit organisasi --',
    'access_scope_added' => 'Cakupan akses berhasil ditambahkan.',
    'access_scope_add_failed' => 'Gagal menambah cakupan akses.',
    'access_scope_updated' => 'Cakupan akses berhasil diperbarui.',
    'access_scope_deleted' => 'Cakupan akses berhasil dihapus.',

];
