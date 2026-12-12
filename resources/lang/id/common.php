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

    'add' => 'Tambah :entity',
    'edit' => 'Edit :entity',
    'edit_with_id' => 'Edit :entity #:id',
    'detail_with_id' => 'Detail :entity #:id',
    'list' => 'Daftar :entity',

    'save' => 'Simpan',
    'update' => 'Update',
    'cancel_edit' => 'Batal Edit',
    'next_label' => 'Lanjut',
    'previous_label' => 'Sebelumnya',
    'back_to_list' => 'Kembali ke Daftar',
    'edit_label' => 'Edit',
    'detail_label' => 'Detail',
    'delete_label' => 'Hapus',
    'activate' => 'Aktifkan',
    'deactivate' => 'Nonaktifkan',
    'active' => 'Aktif',
    'inactive' => 'Nonaktif',

    'id_column' => 'ID',
    'name_column' => 'Nama',
    'email_column' => 'Email',
    'password_column' => 'Password',
    'roles_column' => 'Role',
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
    'password_placeholder' => 'Password',
    'password_update_hint' => 'Kosongkan jika tidak ingin mengubah password.',
    'code_placeholder' => 'Kode :entity',
    'search_by_name_or_code' => 'Cari nama atau code...',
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
    'reset_filter_label' => 'Reset Filter',

    'loading' => 'Memuat data...',
    'processing' => 'Memproses...',
    'no_data' => 'Belum ada data.',
    'load_failed' => 'Gagal memuat data.',
    'load_entity_failed' => 'Gagal memuat data :entity.',
    'save_failed' => 'Gagal menyimpan data.',
    'status_change_failed' => 'Gagal mengubah status :entity.',
    'entity_activated' => ':entity berhasil diaktifkan.',
    'entity_deactivated' => ':entity berhasil dinonaktifkan.',
    'entity_created' => ':entity berhasil disimpan.',
    'entity_updated' => ':entity berhasil diupdate.',
    'entity_deleted' => ':entity berhasil dihapus.',
    'delete_failed' => 'Gagal menghapus data.',
    'confirm_delete_label' => 'Yakin Hapus?',

    'role_name_column' => 'Nama Role',
    'role_name_placeholder' => 'Nama role',
    'permissions_saved' => 'Permission berhasil disimpan.',
    'permissions_save_failed' => 'Gagal menyimpan permission.',

    'search_user_placeholder' => 'Cari nama atau email user...',
    'select_user_first' => '-- pilih user dahulu --',
    'no_user_selected' => 'Pilih user untuk mengelola akses.',
    'assign_label' => 'Assign',
    'revoke_label' => 'Cabut',
    'role_assigned' => 'Role berhasil di-assign.',
    'role_assign_failed' => 'Gagal assign role.',
    'role_revoked' => 'Role berhasil dicabut.',
    'role_revoke_failed' => 'Gagal mencabut role.',
    'roles_label' => 'Role',
    'no_roles_assigned' => 'Belum ada role.',
    'select_role_placeholder' => '-- pilih role --',
    'no_role_badge' => 'Belum ada role',
    'no_scope_badge' => 'Belum ada scope',

    'access_scopes_label' => 'Access Scope',
    'no_access_scopes' => 'Belum ada access scope.',
    'access_level_column' => 'Access Level',
    'organization_unit_column' => 'Unit Organisasi',
    'starts_at_column' => 'Mulai',
    'ends_at_column' => 'Berakhir',
    'select_access_level_placeholder' => '-- pilih access level --',
    'select_organization_unit_placeholder' => '-- pilih unit organisasi --',
    'access_scope_added' => 'Access scope berhasil ditambahkan.',
    'access_scope_add_failed' => 'Gagal menambah access scope.',
    'access_scope_updated' => 'Access scope berhasil diupdate.',
    'access_scope_deleted' => 'Access scope berhasil dihapus.',

];
