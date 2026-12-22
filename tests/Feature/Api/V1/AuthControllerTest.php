<?php

namespace Tests\Feature\Api\V1;

use App\JsonApi\JsonApi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    private function loginPayload(array $attributes): array
    {
        return [
            'data' => [
                'type' => 'logins',
                'attributes' => $attributes,
            ],
        ];
    }

    private function postJsonApi(string $uri, array $data): TestResponse
    {
        return $this->call('POST', $uri, server: [
            'CONTENT_TYPE' => JsonApi::MEDIA_TYPE,
            'HTTP_ACCEPT' => JsonApi::MEDIA_TYPE,
        ], content: json_encode($data));
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'amil@example.test',
            'password' => Hash::make('secret123'),
        ]);

        $payload = $this->loginPayload([
            'email' => 'amil@example.test',
            'password' => 'secret123',
            'device_name' => 'phpunit',
        ]);

        $response = $this->postJsonApi('/api/v1/auth/login', $payload);

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonStructure([
                'jsonapi' => ['version'],
                'data' => ['type', 'id', 'attributes' => ['name', 'email'], 'meta' => ['token', 'token_type']],
            ])
            ->assertJsonPath('data.type', 'users')
            ->assertJsonPath('data.id', (string) $user->id);

        $this->recordApiExample('v1', 'Auth', 'Login', 'POST', '/api/v1/auth/login', $response, $payload);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'amil@example.test',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJsonApi('/api/v1/auth/login', $this->loginPayload([
            'email' => 'amil@example.test',
            'password' => 'wrong-password',
        ]));

        $response->assertStatus(422)
            ->assertJsonStructure([
                'errors' => [['status', 'title', 'detail', 'source' => ['pointer']]],
            ])
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/email');
    }

    /** §25 D-03: Akun Terhapus tidak bisa login lewat API. */
    public function test_soft_deleted_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'amil@example.test',
            'password' => Hash::make('secret123'),
        ]);
        $user->delete();

        $response = $this->postJsonApi('/api/v1/auth/login', $this->loginPayload([
            'email' => 'amil@example.test',
            'password' => 'secret123',
            'device_name' => 'phpunit',
        ]));

        $response->assertStatus(422);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_requires_email_and_password(): void
    {
        $response = $this->postJsonApi('/api/v1/auth/login', $this->loginPayload([]));

        $response->assertStatus(422)
            ->assertJsonStructure([
                'errors' => [['status', 'title', 'source' => ['pointer']]],
            ]);
    }

    public function test_login_rejects_mismatched_resource_type(): void
    {
        $response = $this->postJsonApi('/api/v1/auth/login', [
            'data' => [
                'type' => 'wrong-type',
                'attributes' => ['email' => 'a@a.com', 'password' => 'secret'],
            ],
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.source.pointer', '/data/type');
    }

    public function test_authenticated_user_can_fetch_profile_and_logout(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('test-device')->plainTextToken;

        $meResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('data.id', (string) $user->id)
            ->assertJsonPath('data.attributes.email', $user->email);

        $this->recordApiExample('v1', 'Auth', 'Me', 'GET', '/api/v1/auth/me', $meResponse);

        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(204);

        $this->recordApiExample('v1', 'Auth', 'Logout', 'DELETE', '/api/v1/auth/logout', $logoutResponse);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonStructure(['errors' => [['status', 'title']]]);
    }

    public function test_logout_all_revokes_every_token_of_the_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $currentToken = $user->createToken('phone')->plainTextToken;
        $otherDeviceToken = $user->createToken('laptop')->plainTextToken;
        $otherUser->createToken('phone');

        $response = $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->deleteJson('/api/v1/auth/logout-all');

        $response->assertNoContent();

        $this->recordApiExample('v1', 'Auth', 'Logout All Devices', 'DELETE', '/api/v1/auth/logout-all', $response);

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $otherUser->id]);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$otherDeviceToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_logout_only_revokes_current_token(): void
    {
        $user = User::factory()->create();

        $currentToken = $user->createToken('phone')->plainTextToken;
        $otherDeviceToken = $user->createToken('laptop')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->deleteJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$otherDeviceToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200);
    }

    public function test_logout_all_requires_authentication(): void
    {
        $this->deleteJson('/api/v1/auth/logout-all')
            ->assertStatus(401);
    }

    public function test_login_is_rate_limited_after_max_attempts(): void
    {
        config(['rate-limit.login.max_attempts' => 2]);

        User::factory()->create([
            'email' => 'amil@example.test',
            'password' => Hash::make('secret123'),
        ]);

        $wrongPayload = $this->loginPayload(['email' => 'amil@example.test', 'password' => 'wrong-password']);

        $this->postJsonApi('/api/v1/auth/login', $wrongPayload)->assertStatus(422);
        $this->postJsonApi('/api/v1/auth/login', $wrongPayload)->assertStatus(422);

        $response = $this->postJsonApi('/api/v1/auth/login', $this->loginPayload([
            'email' => 'amil@example.test',
            'password' => 'secret123',
        ]));

        $response->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('errors.0.status', '429');
    }

    public function test_login_rate_limit_is_scoped_per_email(): void
    {
        config(['rate-limit.login.max_attempts' => 1]);

        User::factory()->create(['email' => 'other@example.test', 'password' => Hash::make('secret123')]);

        $this->postJsonApi('/api/v1/auth/login', $this->loginPayload([
            'email' => 'locked@example.test',
            'password' => 'wrong-password',
        ]))->assertStatus(422);

        $this->postJsonApi('/api/v1/auth/login', $this->loginPayload([
            'email' => 'other@example.test',
            'password' => 'secret123',
        ]))->assertStatus(200);
    }

    public function test_unverified_user_is_blocked_from_business_endpoints(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('phone')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/organization-units')
            ->assertStatus(403)
            ->assertJsonPath('errors.0.detail', 'Your email address is not verified.');
    }

    public function test_unverified_user_can_still_access_own_account_endpoints(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('phone')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/v1/auth/logout-all')
            ->assertNoContent();
    }
}
