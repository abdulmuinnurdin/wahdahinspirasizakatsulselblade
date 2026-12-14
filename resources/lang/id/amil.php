<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Amil Module Strings
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/en/amil.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'entity' => 'Amil',
    'subtitle' => 'Profil dan data pribadi Amil',
    'menu' => 'Amil',
    'menu_group' => 'Data',

    'search_placeholder' => 'Cari nama atau code Amil...',
    'add_button' => 'Tambah Amil',

    'user_id_label' => 'User ID',
    'user_id_placeholder' => 'ID user yang jadi Amil',
    'user_id_hint' => 'Masukkan ID user yang sudah terdaftar (belum punya profil Amil lain).',

    'create_subtitle' => 'Tambah data Amil baru beserta akun login',
    'card_account_data' => 'Data Akun',
    'card_profile_data' => 'Data Profil Amil',
    'card_role_scope_data' => 'Role & Scope Access',
    'wizard_step_account' => 'Akun',
    'wizard_step_profile' => 'Profil',
    'wizard_step_role_scope' => 'Role & Scope',
    'role_scope_optional_hint' => 'Role wajib dipilih. Scope Access (Access Level & Organization Unit) opsional, bisa dilengkapi nanti lewat menu Access — tapi perlu diingat, Scope Access TIDAK otomatis mengikuti perpindahan jabatan/unit Amil di kemudian hari. Kalau Amil pindah unit, update scope-nya manual lewat menu Access.',
    'password_column' => 'Password',
    'select_role_placeholder' => '-- pilih role --',

    'full_name_column' => 'Nama Lengkap',
    'phone_column' => 'Telepon',
    'status_column' => 'Status',
    'detail_label' => 'Detail',

    'tab_profile' => 'Profil',
    'tab_addresses' => 'Alamat',
    'tab_family' => 'Keluarga',
    'tab_education' => 'Pendidikan',
    'tab_certification_training' => 'Sertifikasi & Pelatihan',
    'tab_documents' => 'Dokumen',
    'tab_assignments' => 'Amanah Di WIZ',

    'place_of_birth_column' => 'Tempat Lahir',
    'date_of_birth_column' => 'Tanggal Lahir',
    'started_at_column' => 'Tanggal Mulai',

    'avatar_label' => 'Foto Profil',
    'change_avatar' => 'Ganti Foto Profil',
    'upload_photo_action' => 'Upload Foto',
    'remove_photo_action' => 'Hapus Foto',

    'unit_organisasi_label' => 'Unit Organisasi',
    'role_label' => 'Role',
    'scope_access_label' => 'Scope Access',
    'active_since_label' => 'Aktif Sejak',

    'membership_label' => 'Status Keanggotaan',
    'membership_help' => 'Membership menandai mulai aktifnya seorang Amil di WIZ. Saat membership diakhiri, seluruh penugasan (assignment), jabatan kepegawaian (employment), dan hak akses (role) Amil ini akan ikut diakhiri/dicabut otomatis.',
    'membership_active' => 'Aktif sejak',
    'membership_ended' => 'Berakhir',
    'membership_none' => 'Belum punya membership',
    'membership_create' => 'Buat Membership',
    'membership_end' => 'Akhiri Membership',
    'membership_created' => 'Membership berhasil dibuat.',
    'membership_ended_toast' => 'Membership berhasil diakhiri.',
    'confirm_end_membership' => 'Akhiri membership Amil ini? Seluruh akses sistem (role & scope) milik user terhubung akan ikut dicabut.',

    'address_type_column' => 'Jenis Alamat',
    'address_column' => 'Alamat',
    'postal_code_column' => 'Kode Pos',
    'is_primary_column' => 'Utama',

    'relationship_type_column' => 'Hubungan',
    'relationship_wife' => 'Istri',
    'relationship_child' => 'Anak',
    'relationship_parent' => 'Orang Tua',
    'relationship_sibling' => 'Saudara',

    'education_level_column' => 'Tingkat Pendidikan',
    'institution_name_column' => 'Institusi',
    'graduation_year_column' => 'Tahun Lulus',

    'certification_name_column' => 'Nama Sertifikasi',
    'training_name_column' => 'Nama Pelatihan',
    'issuer_column' => 'Penerbit',
    'organizer_column' => 'Penyelenggara',
    'issued_at_column' => 'Tanggal Terbit',
    'start_date_column' => 'Tanggal Mulai',
    'end_date_column' => 'Tanggal Selesai',
    'expires_at_column' => 'Kadaluarsa',
    'certificate_number_column' => 'Nomor Sertifikat',

    'document_type_column' => 'Jenis Dokumen',
    'file_column' => 'File',
    'upload_document' => 'Unggah Dokumen',
    'set_as_avatar' => 'Jadikan Avatar',
    'confirm_set_as_avatar' => 'Jadikan foto ini sebagai avatar profil?',
    'avatar_updated' => 'Avatar profil berhasil diperbarui.',
    'confirm_remove_avatar' => 'Hapus avatar profil?',
    'avatar_removed' => 'Avatar profil berhasil dihapus.',

    'reset_password_section' => 'Reset Password',
    'new_password_column' => 'Password Baru',
    'confirm_password_column' => 'Konfirmasi Password',
    'reset_password_button' => 'Reset Password',
    'password_mismatch' => 'Konfirmasi password tidak sama.',
    'password_too_short' => 'Password minimal 8 karakter.',
    'generate_code_button' => 'Generate',
    'generate_code_failed' => 'Gagal mengambil saran kode. Isi kode secara manual.',
    'confirm_reset_password' => 'Reset password akun ini? Amil harus login ulang dengan password baru.',
    'password_reset_success' => 'Password berhasil direset.',
    'document_uploaded' => 'Dokumen berhasil diunggah.',

    'assignment_organization_unit_column' => 'Unit Organisasi',
    'assignment_position_column' => 'Posisi',
    'assignment_status_column' => 'Status',
    'assignment_starts_at_column' => 'Mulai',
    'assignment_ends_at_column' => 'Berakhir',
    'assignment_notes_column' => 'Catatan',
    'assignment_status_ended' => 'Berakhir',
    'assignment_select_organization_unit' => 'Pilih Unit Organisasi',
    'assignment_select_position' => 'Pilih Posisi',
    'assignment_add_button' => 'Tambah Amanah',
    'assignment_set_primary_action' => 'Jadikan Utama',
    'assignment_end_action' => 'Akhiri',
    'assignment_confirm_action' => 'Konfirmasi',
    'assignment_reason_label' => 'Alasan',
    'assignment_reason_placeholder' => 'Alasan (wajib diisi)',
    'assignment_reason_required' => 'Alasan wajib diisi.',
    'assignment_created' => 'Amanah berhasil ditambahkan.',
    'assignment_ended_toast' => 'Amanah berhasil diakhiri.',
    'assignment_primary_updated' => 'Amanah utama berhasil diperbarui.',
    'assignment_no_membership' => 'Amil harus memiliki membership aktif sebelum menambahkan amanah.',
];
