<?php

namespace App\Support\TwoFactor;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

/**
 * Wrapper tipis di atas Google2FA, dipakai dari TwoFactorAuthenticationService (setup,
 * authenticated) MAUPUN VerifyTwoFactorChallengeAction (login-time, pre-auth) supaya
 * panggilan Google2FA::verifyKey() tidak terduplikasi di dua tempat. TIDAK menyimpan
 * state apa pun, tidak menulis log/audit — murni primitif TOTP.
 */
final class TotpCodeVerifier
{
    public function __construct(private readonly Google2FA $google2fa)
    {
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    public function verify(string $secret, string $code): bool
    {
        return (bool) $this->google2fa->verifyKey($secret, $code);
    }

    /** SVG QR code, siap dipakai sebagai data-URI <img src="data:image/svg+xml;base64,...">. */
    public function qrCodeSvg(string $issuer, string $holderEmail, string $secret): string
    {
        $uri = $this->google2fa->getQRCodeUrl($issuer, $holderEmail, $secret);

        $renderer = new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd());

        return (new Writer($renderer))->writeString($uri);
    }
}
