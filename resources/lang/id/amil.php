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

    'search_placeholder' => 'Cari nama atau kode Amil...',
    'add_button' => 'Tambah Amil',

    'user_id_label' => 'ID Pengguna',
    'user_id_placeholder' => 'ID pengguna yang jadi Amil',
    'user_id_hint' => 'Masukkan ID pengguna yang sudah terdaftar (belum punya profil Amil lain).',

    'create_subtitle' => 'Tambah data Amil baru beserta akun masuk',
    'register_heading' => 'Daftarkan Amil',
    'register_subheading' => 'Isi formulir ini untuk mendapatkan akses langsung',
    'card_account_data' => 'Data Akun',
    'card_profile_data' => 'Data Profil Amil',
    'card_role_scope_data' => 'Peran & Cakupan Akses',
    'wizard_step_account' => 'Akun',
    'wizard_step_profile' => 'Profil',
    'wizard_step_role_scope' => 'Peran & Cakupan',
    'role_scope_optional_hint' => 'Peran wajib dipilih. Cakupan Akses (Tingkat Akses & Unit Organisasi) opsional, bisa dilengkapi nanti lewat menu Akses — tapi perlu diingat, Cakupan Akses TIDAK otomatis mengikuti perpindahan jabatan/unit Amil di kemudian hari. Kalau Amil pindah unit, perbarui cakupannya secara manual lewat menu Akses.',
    'password_column' => 'Kata Sandi',
    'select_role_placeholder' => '-- pilih peran --',

    'full_name_column' => 'Nama Lengkap',
    'phone_column' => 'Telepon',
    'whatsapp_number_column' => 'Nomor WhatsApp',
    'whatsapp_number_hint' => 'Untuk notifikasi sistem. Format 08xxx, 62xxx, atau +62xxx — disimpan sebagai 62xxx.',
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
    'upload_photo_action' => 'Unggah Foto',
    'remove_photo_action' => 'Hapus Foto',

    'unit_organisasi_label' => 'Unit Organisasi',
    'role_label' => 'Peran',
    'scope_access_label' => 'Cakupan Akses',
    'active_since_label' => 'Aktif Sejak',
    'assignment_label' => 'Amanah',
    'assignment_position_label' => 'Amanah/Jabatan',

    'membership_label' => 'Status Keanggotaan',
    'membership_help' => 'Keanggotaan menandai mulai aktifnya seorang Amil di WIZ. Saat keanggotaan diakhiri, seluruh penugasan (amanah), jabatan kepegawaian, dan peran (hak akses) Amil ini akan ikut diakhiri/dicabut otomatis.',
    'membership_active' => 'Aktif sejak',
    'membership_ended' => 'Berakhir',
    'membership_none' => 'Belum punya keanggotaan',
    'membership_create' => 'Buat Keanggotaan',
    'membership_end' => 'Akhiri Keanggotaan',
    'membership_created' => 'Keanggotaan berhasil dibuat.',
    'membership_ended_toast' => 'Keanggotaan berhasil diakhiri.',
    'confirm_end_membership' => 'Akhiri keanggotaan Amil ini? Seluruh akses sistem (peran & cakupan) milik pengguna terhubung akan ikut dicabut.',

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
    'file_column' => 'Berkas',
    'upload_document' => 'Unggah Dokumen',
    'set_as_avatar' => 'Jadikan Foto Profil',
    'confirm_set_as_avatar' => 'Jadikan foto ini sebagai foto profil?',
    'avatar_updated' => 'Foto profil berhasil diperbarui.',
    'confirm_remove_avatar' => 'Hapus foto profil?',
    'avatar_removed' => 'Foto profil berhasil dihapus.',

    'reset_password_section' => 'Atur Ulang Kata Sandi',
    'new_password_column' => 'Kata Sandi Baru',
    'confirm_password_column' => 'Konfirmasi Kata Sandi',
    'reset_password_button' => 'Atur Ulang Kata Sandi',
    'password_mismatch' => 'Konfirmasi kata sandi tidak sama.',
    'password_too_short' => 'Kata sandi minimal 8 karakter.',
    'generate_code_button' => 'Buat Otomatis',
    'generate_code_failed' => 'Gagal mengambil saran kode. Isi kode secara manual.',
    'confirm_reset_password' => 'Atur ulang kata sandi akun ini? Amil harus masuk ulang dengan kata sandi baru.',
    'password_reset_success' => 'Kata sandi berhasil diatur ulang.',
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
    'assignment_no_membership' => 'Amil harus memiliki keanggotaan aktif sebelum menambahkan amanah.',
];
