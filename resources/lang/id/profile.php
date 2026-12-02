<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Profile Page Strings
    |--------------------------------------------------------------------------
    |
    | Teks halaman /profile (ProfileController). Key wajib 1:1 sama dengan
    | resources/lang/en/profile.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'title' => 'Update Profile',
    'header_subtitle' => 'Perbarui data akun Anda',
    'breadcrumb' => 'Profile',

    'account_section_title' => 'Data Profile',
    'name_label' => 'Nama',
    'name_placeholder' => 'Nama lengkap',
    'email_label' => 'Email',
    'email_placeholder' => 'Alamat email',
    'password_label' => 'Password Baru',
    'password_help' => 'Kosongkan jika tidak ingin mengubah password.',
    'password_placeholder' => 'Password baru',
    'password_confirmation_label' => 'Konfirmasi Password Baru',
    'password_confirmation_placeholder' => 'Ulangi password baru',
    'save_button' => 'Simpan Perubahan',

    'avatar_section_title' => 'Foto Profil',
    'avatar_help' => 'Format JPG/PNG/WEBP, maksimal 2 MB. Foto akan otomatis dikompres.',
    'avatar_upload_button' => 'Upload Foto',
    'avatar_remove_button' => 'Hapus Foto',
    'avatar_remove_confirm' => 'Hapus foto profil?',
    'avatar_placeholder_alt' => 'Foto profil belum diatur',

    'language_section_title' => 'Preferensi Bahasa',
    'language_help' => 'Pilih bahasa tampilan untuk akun Anda.',

    'status' => [
        'updated' => 'Profil berhasil diperbarui.',
        'avatar_updated' => 'Foto profil berhasil diperbarui.',
        'avatar_removed' => 'Foto profil berhasil dihapus.',
    ],

];
