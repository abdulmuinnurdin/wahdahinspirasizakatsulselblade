<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorLoginChallengeWebTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithTotp(string $password = 'secret123'): array
    {
        $secret = (new Google2FA())->generateSecretKey();

        $user = User::factory()->create([
            'password' => Hash::make($password),
            'two_factor_method' => 'totp',
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ]);

        return [$user, $secret];
    }

    public function test_login_with_two_factor_redirects_to_challenge_without_authenticating(): void
    {
        [$user] = $this->createUserWithTotp();

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $response->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->assertNotNull(session('two_factor_challenge_token'));
    }

    public function test_challenge_with_valid_code_logs_in_and_regenerates_session(): void
    {
        [$user, $secret] = $this->createUserWithTotp();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $sessionIdBeforeChallenge = session()->getId();

        $validCode = (new Google2FA())->getCurrentOtp($secret);

        $response = $this->post('/two-factor-challenge', ['code' => $validCode]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionIdBeforeChallenge, session()->getId());
        $this->assertNull(session('two_factor_challenge_token'));
    }

    public function test_challenge_with_invalid_code_does_not_authenticate(): void
    {
        [$user] = $this->createUserWithTotp();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $response = $this->post('/two-factor-challenge', ['code' => '000000']);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_login_throttling_still_applies_to_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_without_two_factor_authenticates_directly(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_resend_redirects_back_to_challenge_with_status(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'two_factor_method' => 'email',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $response = $this->post('/two-factor-challenge/resend');

        $response->assertRedirect(route('two-factor.challenge'))->assertSessionHas('status');
    }

    public function test_challenge_page_redirects_guest_without_pending_challenge_to_login(): void
    {
        $response = $this->get('/two-factor-challenge');

        $response->assertRedirect(route('login'));
    }
}
