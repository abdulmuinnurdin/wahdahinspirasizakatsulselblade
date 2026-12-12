<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Profile Page Strings
    |--------------------------------------------------------------------------
    |
    | Key wajib 1:1 sama dengan resources/lang/id/profile.php sesuai
    | ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 2.
    |
    */

    'title' => 'Update Profile',
    'header_subtitle' => 'Update your account data',
    'breadcrumb' => 'Profile',

    'account_section_title' => 'Profile Data',
    'name_label' => 'Name',
    'name_placeholder' => 'Full name',
    'email_label' => 'Email',
    'email_placeholder' => 'Email address',
    'password_label' => 'New Password',
    'password_help' => 'Leave blank if you do not want to change the password.',
    'password_placeholder' => 'New password',
    'password_confirmation_label' => 'Confirm New Password',
    'password_confirmation_placeholder' => 'Repeat new password',
    'save_button' => 'Save Changes',

    'avatar_section_title' => 'Profile Photo',
    'avatar_help' => 'JPG/PNG/WEBP format, max 2 MB. The photo will be compressed automatically.',
    'avatar_upload_button' => 'Upload Photo',
    'avatar_remove_button' => 'Remove Photo',
    'avatar_remove_confirm' => 'Remove profile photo?',
    'avatar_placeholder_alt' => 'Profile photo not set',

    'language_section_title' => 'Language Preference',
    'language_help' => 'Choose the display language for your account.',

    'two_factor_section_title' => 'Two-Factor Authentication (2FA)',
    'two_factor_help' => 'Protect your account with an extra code at login, via an Authenticator app or email.',
    'two_factor_status_enabled' => 'Enabled via :method.',
    'two_factor_status_disabled' => 'Not enabled yet.',
    'two_factor_method_totp' => 'Authenticator App',
    'two_factor_method_email' => 'Email Code',
    'two_factor_enable_totp_button' => 'Enable via Authenticator App',
    'two_factor_enable_email_button' => 'Enable via Email',
    'two_factor_confirm_label' => 'Enter the code to confirm',
    'two_factor_confirm_button' => 'Confirm & Enable',
    'two_factor_disable_button' => 'Disable 2FA',
    'two_factor_disable_confirm' => 'Disable two-factor authentication?',
    'two_factor_password_label' => 'Enter your password',
    'two_factor_regenerate_button' => 'Regenerate Recovery Codes',
    'two_factor_regenerate_confirm' => 'Your old recovery codes will stop working. Continue?',
    'two_factor_recovery_codes_title' => 'Save Your Recovery Codes',
    'two_factor_recovery_codes_help' => "Each code can only be used once to log in if you can't access your main 2FA method. Keep them somewhere safe — they will NOT be shown again.",
    'two_factor_scan_qr_help' => 'Scan this QR code with Google Authenticator or a similar app, then enter the code it shows.',
    'two_factor_secret_fallback' => "Can't scan? Enter this code manually:",

    'status' => [
        'updated' => 'Profile updated successfully.',
        'avatar_updated' => 'Profile photo updated successfully.',
        'avatar_removed' => 'Profile photo removed successfully.',
        'two_factor_email_otp_sent' => 'A verification code has been sent to your email.',
        'two_factor_enabled' => 'Two-factor authentication enabled successfully.',
        'two_factor_disabled' => 'Two-factor authentication disabled successfully.',
        'two_factor_recovery_codes_regenerated' => 'New recovery codes generated successfully.',
    ],

];
