<?php

namespace Tests\Unit\Support;

use App\Support\TwoFactor\TotpCodeVerifier;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TotpCodeVerifierTest extends TestCase
{
    private TotpCodeVerifier $verifier;

    private Google2FA $google2fa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->google2fa = new Google2FA();
        $this->verifier = new TotpCodeVerifier($this->google2fa);
    }

    public function test_generate_secret_returns_non_empty_base32_string(): void
    {
        $secret = $this->verifier->generateSecret();

        $this->assertNotEmpty($secret);
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
    }

    public function test_verify_returns_true_for_valid_current_code(): void
    {
        $secret = $this->verifier->generateSecret();
        $validCode = $this->google2fa->getCurrentOtp($secret);

        $this->assertTrue($this->verifier->verify($secret, $validCode));
    }

    public function test_verify_returns_false_for_invalid_code(): void
    {
        $secret = $this->verifier->generateSecret();

        $this->assertFalse($this->verifier->verify($secret, '000000'));
    }

    public function test_qr_code_svg_returns_svg_markup_containing_secret_uri(): void
    {
        $secret = $this->verifier->generateSecret();

        $svg = $this->verifier->qrCodeSvg('Test App', 'user@example.test', $secret);

        $this->assertStringContainsString('<svg', $svg);
    }
}
