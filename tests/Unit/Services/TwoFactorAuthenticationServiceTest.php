<?php

namespace Tests\Unit\Services;

use App\Http\Services\TwoFactorAuthenticationService;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationServiceTest extends TestCase
{
    use RefreshDatabase;

    private TwoFactorAuthenticationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(TwoFactorAuthenticationService::class);
    }

    public function test_setup_totp_stores_pending_secret_and_returns_qr_code(): void
    {
        $user = User::factory()->create();

        $result = $this->service->setupTotp($user);

        $this->assertNotEmpty($result['secret']);
        $this->assertStringContainsString('<svg', $result['qr_code_svg']);
        $user->refresh();
        $this->assertSame('totp', $user->two_factor_method);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertFalse($user->hasTwoFactorEnabled());
    }

    public function test_setup_email_sends_otp_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->service->setupEmail($user);

        $user->refresh();
        $this->assertSame('email', $user->two_factor_method);
        Notification::assertSentTo($user, TwoFactorCodeNotification::class);
    }

    public function test_confirm_with_valid_totp_code_enables_two_factor_and_returns_recovery_codes(): void
    {
        $user = User::factory()->create();
        $setup = $this->service->setupTotp($user);
        $validCode = (new Google2FA())->getCurrentOtp($setup['secret']);

        $recoveryCodes = $this->service->confirm($user, $validCode);

        $this->assertCount((int) config('two-factor.recovery_codes_count'), $recoveryCodes);
        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'user.two_factor.enabled',
            'auditable_id' => $user->id,
        ]);
    }

    public function test_confirm_with_invalid_code_throws_validation_exception(): void
    {
        $user = User::factory()->create();
        $this->service->setupTotp($user);

        $this->expectException(ValidationException::class);

        $this->service->confirm($user, '000000');
    }

    public function test_disable_removes_two_factor_columns_when_password_is_correct(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $setup = $this->service->setupTotp($user);
        $this->service->confirm($user, (new Google2FA())->getCurrentOtp($setup['secret']));

        $this->service->disable($user, 'secret123');

        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'user.two_factor.disabled',
            'auditable_id' => $user->id,
        ]);
    }

    public function test_disable_throws_validation_exception_for_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $setup = $this->service->setupTotp($user);
        $this->service->confirm($user, (new Google2FA())->getCurrentOtp($setup['secret']));

        $this->expectException(ValidationException::class);

        $this->service->disable($user, 'wrong-password');
    }

    public function test_regenerate_recovery_codes_replaces_old_codes(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $setup = $this->service->setupTotp($user);
        $oldCodes = $this->service->confirm($user, (new Google2FA())->getCurrentOtp($setup['secret']));

        $newCodes = $this->service->regenerateRecoveryCodes($user, 'secret123');

        $this->assertNotEquals($oldCodes, $newCodes);
        $this->assertCount((int) config('two-factor.recovery_codes_count'), $newCodes);
    }
}
