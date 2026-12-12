<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    'two_factor' => [
        'challenge_title' => 'Two-Factor Verification',
        'challenge_subtitle' => 'Enter the verification code to continue.',
        'code_label' => 'Verification Code',
        'code_placeholder' => 'Enter the 6-digit code',
        'recovery_code_label' => 'Or use a recovery code',
        'recovery_code_placeholder' => 'XXXX-XXXX',
        'use_recovery_code' => 'Use a recovery code',
        'use_code' => 'Use verification code',
        'resend_button' => 'Resend code',
        'code_resent' => 'A new code has been sent to your email.',
        'code_invalid' => 'The verification code is invalid or has expired.',
        'setup_not_pending' => 'There is no pending 2FA setup to confirm.',
        'not_enabled' => '2FA is not enabled for this account.',
        'email_subject' => 'Two-Factor Verification Code',
        'email_heading' => 'Your Verification Code',
        'email_body' => 'Use the following code to complete two-factor verification:',
        'email_expiry' => 'This code expires in :count minutes.',
        'email_ignore' => "If you didn't request this code, you can safely ignore this email.",
        'email_rights' => 'All rights reserved.',
    ],

    'verify_email' => [
        'email_subject' => 'Verify Email Address',
        'email_heading' => 'Verify Your Email Address',
        'email_greeting' => 'Hello, :name',
        'email_body' => 'Please click the button below to verify the email address of your account.',
        'email_button' => 'Verify Email',
        'email_expiry' => 'This verification link will expire in :count minutes.',
        'email_ignore' => 'If you do not own this account, no further action is required.',
        'email_trouble' => 'If you\'re having trouble clicking the ":actionText" button, copy and paste the URL below into your web browser:',
    ],

];
