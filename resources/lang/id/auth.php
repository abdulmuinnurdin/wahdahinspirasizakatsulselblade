<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/en/auth.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'failed' => 'Email atau password tidak sesuai dengan data kami.',
    'password' => 'Password yang dimasukkan salah.',
    'throttle' => 'Terlalu banyak percobaan login. Coba lagi dalam :seconds detik.',

    'two_factor' => [
        'challenge_title' => 'Verifikasi Dua Langkah',
        'challenge_subtitle' => 'Masukkan kode verifikasi untuk melanjutkan.',
        'code_label' => 'Kode Verifikasi',
        'code_placeholder' => 'Masukkan 6 digit kode',
        'recovery_code_label' => 'Atau gunakan recovery code',
        'recovery_code_placeholder' => 'XXXX-XXXX',
        'use_recovery_code' => 'Gunakan recovery code',
        'use_code' => 'Gunakan kode verifikasi',
        'resend_button' => 'Kirim ulang kode',
        'code_resent' => 'Kode baru telah dikirim ke email Anda.',
        'code_invalid' => 'Kode verifikasi tidak valid atau sudah tidak berlaku.',
        'setup_not_pending' => 'Tidak ada setup 2FA yang menunggu konfirmasi.',
        'not_enabled' => '2FA belum diaktifkan untuk akun ini.',
        'email_subject' => 'Kode Verifikasi Dua Langkah',
        'email_heading' => 'Kode Verifikasi Anda',
        'email_body' => 'Gunakan kode berikut untuk menyelesaikan verifikasi dua langkah:',
        'email_expiry' => 'Kode ini berlaku selama :count menit.',
        'email_ignore' => 'Jika Anda tidak meminta kode ini, abaikan email ini.',
        'email_rights' => 'Hak cipta dilindungi.',
    ],

    'verify_email' => [
        'email_subject' => 'Verifikasi Alamat Email',
        'email_heading' => 'Verifikasi Alamat Email Anda',
        'email_greeting' => 'Halo, :name',
        'email_body' => 'Klik tombol di bawah ini untuk memverifikasi alamat email akun Anda.',
        'email_button' => 'Verifikasi Email',
        'email_expiry' => 'Link verifikasi ini berlaku selama :count menit.',
        'email_ignore' => 'Jika Anda tidak merasa memiliki akun ini, abaikan email ini.',
        'email_trouble' => 'Jika tombol ":actionText" tidak bisa diklik, salin dan tempel URL berikut ke browser Anda:',
    ],

];
