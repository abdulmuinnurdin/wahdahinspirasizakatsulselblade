<?php

namespace Tests\Feature\Auth;

use App\JsonApi\JsonApi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorLoginChallengeApiTest extends TestCase
{
    use RefreshDatabase;

    private function postJsonApi(string $uri, array $data): TestResponse
    {
        return $this->call('POST', $uri, server: [
            'CONTENT_TYPE' => JsonApi::MEDIA_TYPE,
            'HTTP_ACCEPT' => JsonApi::MEDIA_TYPE,
        ], content: json_encode($data));
    }

    private function createUserWithTotp(string $password = 'secret123'): array
    {
        $secret = (new Google2FA)->generateSecretKey();

        $user = User::factory()->create([
            'password' => Hash::make($password),
            'two_factor_method' => 'totp',
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [Hash::make('RECOVERY-CODE')],
        ]);

        return [$user, $secret];
    }

    public function test_login_with_two_factor_enabled_returns_challenge_meta_instead_of_token(): void
    {
        [$user] = $this->createUserWithTotp();

        $response = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'logins',
                'attributes' => ['email' => $user->email, 'password' => 'secret123'],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonMissingPath('data')
            ->assertJsonPath('meta.two_factor_required', true)
            ->assertJsonPath('meta.method', 'totp')
            ->assertJsonStructure(['meta' => ['challenge_token']]);
    }

    public function test_challenge_with_valid_totp_code_returns_token(): void
    {
        [$user, $secret] = $this->createUserWithTotp();

        $loginResponse = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'logins',
                'attributes' => ['email' => $user->email, 'password' => 'secret123'],
            ],
        ]);

        $challengeToken = $loginResponse->json('meta.challenge_token');
        $validCode = (new Google2FA)->getCurrentOtp($secret);

        $response = $this->postJsonApi('/api/v1/auth/two-factor-challenge', [
            'data' => [
                'type' => 'two-factor-challenges',
                'attributes' => ['challenge_token' => $challengeToken, 'code' => $validCode],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.type', 'users')
            ->assertJsonStructure(['data' => ['meta' => ['token', 'token_type']]]);
    }

    /** §25 D-03: challenge yang pending tidak bisa diselesaikan setelah akun dihapus. */
    public function test_challenge_fails_after_user_is_soft_deleted(): void
    {
        [$user, $secret] = $this->createUserWithTotp();

        $challengeToken = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'logins',
                'attributes' => ['email' => $user->email, 'password' => 'secret123'],
            ],
        ])->json('meta.challenge_token');

        $user->delete();

        $response = $this->postJsonApi('/api/v1/auth/two-factor-challenge', [
            'data' => [
                'type' => 'two-factor-challenges',
                'attributes' => ['challenge_token' => $challengeToken, 'code' => (new Google2FA)->getCurrentOtp($secret)],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_challenge_with_invalid_code_returns_422(): void
    {
        [$user] = $this->createUserWithTotp();

        $loginResponse = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'logins',
                'attributes' => ['email' => $user->email, 'password' => 'secret123'],
            ],
        ]);

        $challengeToken = $loginResponse->json('meta.challenge_token');

        $response = $this->postJsonApi('/api/v1/auth/two-factor-challenge', [
            'data' => [
                'type' => 'two-factor-challenges',
                'attributes' => ['challenge_token' => $challengeToken, 'code' => '000000'],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/code');
    }

    public function test_challenge_with_valid_recovery_code_consumes_it_and_returns_token(): void
    {
        [$user] = $this->createUserWithTotp();
        $user->forceFill(['two_factor_recovery_codes' => [Hash::make('MYRECOVERYCODE')]])->save();

        $loginResponse = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'logins',
                'attributes' => ['email' => $user->email, 'password' => 'secret123'],
            ],
        ]);

        $challengeToken = $loginResponse->json('meta.challenge_token');

        $response = $this->postJsonApi('/api/v1/auth/two-factor-challenge', [
            'data' => [
                'type' => 'two-factor-challenges',
                'attributes' => ['challenge_token' => $challengeToken, 'recovery_code' => 'MYRECOVERYCODE'],
            ],
        ]);

        $response->assertStatus(200);
        $user->refresh();
        $this->assertEmpty($user->two_factor_recovery_codes);
    }

    public function test_challenge_with_invalid_token_returns_422(): void
    {
        $response = $this->postJsonApi('/api/v1/auth/two-factor-challenge', [
            'data' => [
                'type' => 'two-factor-challenges',
                'attributes' => ['challenge_token' => 'not-a-real-token', 'code' => '123456'],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_resend_email_otp_returns_no_content_for_valid_or_invalid_token(): void
    {
        $secret = (new Google2FA)->generateSecretKey();
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'two_factor_method' => 'email',
            'two_factor_confirmed_at' => now(),
        ]);

        $loginResponse = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'logins',
                'attributes' => ['email' => $user->email, 'password' => 'secret123'],
            ],
        ]);

        $challengeToken = $loginResponse->json('meta.challenge_token');

        $this->postJsonApi('/api/v1/auth/two-factor-challenge/resend', [
            'data' => ['attributes' => ['challenge_token' => $challengeToken]],
        ])->assertNoContent();

        // Enumeration-safety: token acak tidak boleh membedakan error dari sukses.
        $this->postJsonApi('/api/v1/auth/two-factor-challenge/resend', [
            'data' => ['attributes' => ['challenge_token' => 'not-a-real-token']],
        ])->assertNoContent();
    }

    public function test_login_without_two_factor_returns_token_directly(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $response = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'logins',
                'attributes' => ['email' => $user->email, 'password' => 'secret123'],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonMissingPath('meta.two_factor_required')
            ->assertJsonStructure(['data' => ['meta' => ['token', 'token_type']]]);
    }
}
