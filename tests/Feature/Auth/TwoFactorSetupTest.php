<?php

namespace Tests\Feature\Auth;

use App\JsonApi\JsonApi;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorSetupTest extends TestCase
{
    use RefreshDatabase;

    private function postJsonApi(string $uri, array $data, ?string $token = null): TestResponse
    {
        $headers = ['CONTENT_TYPE' => JsonApi::MEDIA_TYPE, 'HTTP_ACCEPT' => JsonApi::MEDIA_TYPE];

        if ($token) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }

        return $this->call('POST', $uri, server: $headers, content: json_encode($data));
    }

    // --- Web (ProfileController) ---

    public function test_web_user_can_setup_and_confirm_totp(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.two-factor.totp.setup'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('two_factor_pending_secret');

        $secret = session('two_factor_pending_secret');
        $validCode = (new Google2FA())->getCurrentOtp($secret);

        $this->actingAs($user)
            ->post(route('profile.two-factor.confirm'), ['code' => $validCode])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('two_factor_recovery_codes');

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
    }

    public function test_web_user_can_setup_email_otp_and_confirm(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.two-factor.email.setup'))
            ->assertRedirect(route('profile.edit'));

        Notification::assertSentTo($user, TwoFactorCodeNotification::class, function ($notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        $this->actingAs($user)
            ->post(route('profile.two-factor.confirm'), ['code' => $code])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertSame('email', $user->two_factor_method);
    }

    public function test_web_user_can_disable_two_factor_with_correct_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $secret = (new Google2FA())->generateSecretKey();
        $user->forceFill([
            'two_factor_method' => 'totp',
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [Hash::make('X')],
        ])->save();

        $this->actingAs($user)
            ->delete(route('profile.two-factor.disable'), ['password' => 'secret123'])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
    }

    public function test_web_disable_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $secret = (new Google2FA())->generateSecretKey();
        $user->forceFill([
            'two_factor_method' => 'totp',
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($user)
            ->delete(route('profile.two-factor.disable'), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
    }

    public function test_guest_cannot_access_two_factor_setup_routes(): void
    {
        $this->post(route('profile.two-factor.totp.setup'))
            ->assertRedirect(route('login'));
    }

    // --- API (TwoFactorController) ---

    public function test_api_user_can_setup_and_confirm_totp(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('phpunit')->plainTextToken;

        $setupResponse = $this->postJsonApi('/api/v1/auth/two-factor/totp/setup', [], $token);
        $setupResponse->assertStatus(200)->assertJsonStructure(['meta' => ['secret', 'qr_code_svg']]);

        $secret = $setupResponse->json('meta.secret');
        $validCode = (new Google2FA())->getCurrentOtp($secret);

        $confirmResponse = $this->postJsonApi('/api/v1/auth/two-factor/confirm', [
            'data' => ['type' => 'two-factor-confirmations', 'attributes' => ['code' => $validCode]],
        ], $token);

        $confirmResponse->assertStatus(200)->assertJsonStructure(['meta' => ['recovery_codes']]);
        $this->assertCount((int) config('two-factor.recovery_codes_count'), $confirmResponse->json('meta.recovery_codes'));

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
    }

    public function test_api_confirm_with_invalid_code_returns_422(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->postJsonApi('/api/v1/auth/two-factor/totp/setup', [], $token);

        $response = $this->postJsonApi('/api/v1/auth/two-factor/confirm', [
            'data' => ['type' => 'two-factor-confirmations', 'attributes' => ['code' => '000000']],
        ], $token);

        $response->assertStatus(422);
    }

    public function test_api_user_can_disable_two_factor(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $user->forceFill([
            'two_factor_method' => 'totp',
            'two_factor_secret' => (new Google2FA())->generateSecretKey(),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [Hash::make('X')],
        ])->save();
        $token = $user->createToken('phpunit')->plainTextToken;

        $response = $this->call('DELETE', '/api/v1/auth/two-factor', server: [
            'CONTENT_TYPE' => JsonApi::MEDIA_TYPE,
            'HTTP_ACCEPT' => JsonApi::MEDIA_TYPE,
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ], content: json_encode([
            'data' => ['type' => 'two-factor-disables', 'attributes' => ['password' => 'secret123']],
        ]));

        $response->assertStatus(204);
        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
    }

    public function test_api_two_factor_routes_require_authentication(): void
    {
        $this->postJsonApi('/api/v1/auth/two-factor/totp/setup', [])
            ->assertStatus(401);
    }
}
