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

    'two_factor_section_title' => 'Verifikasi Dua Langkah (2FA)',
    'two_factor_help' => 'Lindungi akun Anda dengan kode tambahan saat login, lewat aplikasi Authenticator atau email.',
    'two_factor_status_enabled' => 'Aktif via :method.',
    'two_factor_status_disabled' => 'Belum diaktifkan.',
    'two_factor_method_totp' => 'Aplikasi Authenticator',
    'two_factor_method_email' => 'Kode via Email',
    'two_factor_enable_totp_button' => 'Aktifkan via Aplikasi Authenticator',
    'two_factor_enable_email_button' => 'Aktifkan via Email',
    'two_factor_confirm_label' => 'Masukkan kode untuk konfirmasi',
    'two_factor_confirm_button' => 'Konfirmasi & Aktifkan',
    'two_factor_disable_button' => 'Nonaktifkan 2FA',
    'two_factor_disable_confirm' => 'Nonaktifkan verifikasi dua langkah?',
    'two_factor_password_label' => 'Masukkan password Anda',
    'two_factor_regenerate_button' => 'Buat Ulang Recovery Codes',
    'two_factor_regenerate_confirm' => 'Recovery codes lama tidak akan bisa dipakai lagi. Lanjutkan?',
    'two_factor_recovery_codes_title' => 'Simpan Recovery Codes Anda',
    'two_factor_recovery_codes_help' => 'Setiap kode hanya bisa dipakai satu kali untuk login jika Anda tidak bisa mengakses metode 2FA utama. Simpan di tempat aman — kode ini TIDAK akan ditampilkan lagi.',
    'two_factor_scan_qr_help' => 'Scan QR code ini dengan aplikasi Google Authenticator atau sejenisnya, lalu masukkan kode yang muncul.',
    'two_factor_secret_fallback' => 'Tidak bisa scan? Masukkan kode ini secara manual:',

    'status' => [
        'updated' => 'Profil berhasil diperbarui.',
        'avatar_updated' => 'Foto profil berhasil diperbarui.',
        'avatar_removed' => 'Foto profil berhasil dihapus.',
        'two_factor_email_otp_sent' => 'Kode verifikasi telah dikirim ke email Anda.',
        'two_factor_enabled' => 'Verifikasi dua langkah berhasil diaktifkan.',
        'two_factor_disabled' => 'Verifikasi dua langkah berhasil dinonaktifkan.',
        'two_factor_recovery_codes_regenerated' => 'Recovery codes baru berhasil dibuat.',
    ],

];
