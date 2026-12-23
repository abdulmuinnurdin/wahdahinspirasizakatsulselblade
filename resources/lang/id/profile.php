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

    'title' => 'Perbarui Profil',
    'header_subtitle' => 'Perbarui data akun Anda',
    'breadcrumb' => 'Profil',

    'account_section_title' => 'Data Profil',
    'name_label' => 'Nama',
    'name_placeholder' => 'Nama lengkap',
    'email_label' => 'Email',
    'email_placeholder' => 'Alamat email',
    'password_label' => 'Kata Sandi Baru',
    'password_help' => 'Kosongkan jika tidak ingin mengubah kata sandi.',
    'password_placeholder' => 'Kata sandi baru',
    'password_confirmation_label' => 'Konfirmasi Kata Sandi Baru',
    'password_confirmation_placeholder' => 'Ulangi kata sandi baru',
    'save_button' => 'Simpan Perubahan',

    'avatar_section_title' => 'Foto Profil',
    'avatar_help' => 'Format JPG/PNG/WEBP, maksimal 2 MB. Foto akan otomatis dikompres.',
    'avatar_upload_button' => 'Unggah Foto',
    'avatar_remove_button' => 'Hapus Foto',
    'avatar_remove_confirm' => 'Hapus foto profil?',
    'avatar_placeholder_alt' => 'Foto profil belum diatur',

    'language_section_title' => 'Preferensi Bahasa',
    'language_help' => 'Pilih bahasa tampilan untuk akun Anda.',

    'two_factor_section_title' => 'Verifikasi Dua Langkah (2FA)',
    'two_factor_help' => 'Lindungi akun Anda dengan kode tambahan saat masuk, lewat aplikasi autentikator atau email.',
    'two_factor_status_enabled' => 'Aktif via :method.',
    'two_factor_status_disabled' => 'Belum diaktifkan.',
    'two_factor_method_totp' => 'Aplikasi Autentikator',
    'two_factor_method_email' => 'Kode via Email',
    'two_factor_enable_totp_button' => 'Aktifkan via Aplikasi Autentikator',
    'two_factor_enable_email_button' => 'Aktifkan via Email',
    'two_factor_confirm_label' => 'Masukkan kode untuk konfirmasi',
    'two_factor_confirm_button' => 'Konfirmasi & Aktifkan',
    'two_factor_disable_button' => 'Nonaktifkan 2FA',
    'two_factor_disable_confirm' => 'Nonaktifkan verifikasi dua langkah?',
    'two_factor_password_label' => 'Masukkan kata sandi Anda',
    'two_factor_regenerate_button' => 'Buat Ulang Kode Pemulihan',
    'two_factor_regenerate_confirm' => 'Kode pemulihan lama tidak akan bisa dipakai lagi. Lanjutkan?',
    'two_factor_recovery_codes_title' => 'Simpan Kode Pemulihan Anda',
    'two_factor_recovery_codes_help' => 'Setiap kode hanya bisa dipakai satu kali untuk masuk jika Anda tidak bisa mengakses metode 2FA utama. Simpan di tempat aman — kode ini TIDAK akan ditampilkan lagi.',
    'two_factor_scan_qr_help' => 'Pindai kode QR ini dengan aplikasi Google Authenticator atau sejenisnya, lalu masukkan kode yang muncul.',
    'two_factor_secret_fallback' => 'Tidak bisa memindai? Masukkan kode ini secara manual:',

    'status' => [
        'updated' => 'Profil berhasil diperbarui.',
        'avatar_updated' => 'Foto profil berhasil diperbarui.',
        'avatar_removed' => 'Foto profil berhasil dihapus.',
        'two_factor_email_otp_sent' => 'Kode verifikasi telah dikirim ke email Anda.',
        'two_factor_enabled' => 'Verifikasi dua langkah berhasil diaktifkan.',
        'two_factor_disabled' => 'Verifikasi dua langkah berhasil dinonaktifkan.',
        'two_factor_recovery_codes_regenerated' => 'Kode pemulihan baru berhasil dibuat.',
    ],

];
