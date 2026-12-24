<?php

namespace Tests\Feature\Api\V1;

use App\JsonApi\JsonApi;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\EmailHash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;
use Tests\TestCase;

/** docs/prd/feature/09-audit-trail.md FR-ACT-02, §17.1 `auth`, BR-ACT-03/05, AC-ACT-01/02 (API Sanctum). */
class AuthActivityApiTest extends TestCase
{
    use RefreshDatabase;

    private function postJsonApi(string $uri, array $data): TestResponse
    {
        return $this->call('POST', $uri, server: [
            'CONTENT_TYPE' => JsonApi::MEDIA_TYPE,
            'HTTP_ACCEPT' => JsonApi::MEDIA_TYPE,
        ], content: json_encode($data));
    }

    private function login(string $email, string $password): TestResponse
    {
        return $this->postJsonApi('/api/v1/auth/login', [
            'data' => ['type' => 'logins', 'attributes' => ['email' => $email, 'password' => $password, 'device_name' => 'phpunit']],
        ]);
    }

    private function authRows(?string $activity = null)
    {
        return UserActivityLog::query()
            ->where('category', UserActivityLog::CATEGORY_AUTH)
            ->when($activity, fn ($query) => $query->where('activity', $activity))
            ->orderBy('id')
            ->get();
    }

    public function test_successful_login_records_succeeded_on_api_channel(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->login($user->email, 'secret123')->assertOk();

        $row = $this->authRows()->sole();
        $this->assertSame('auth.login.succeeded', $row->activity);
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame(UserActivityLog::CHANNEL_API, $row->channel);
        $this->assertSame(['via' => 'password'], $row->metadata);
        $this->assertNotNull($row->ip_address);
    }

    public function test_failed_login_for_existing_account_records_user_id(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->login($user->email, 'wrong-password')->assertStatus(422);

        $row = $this->authRows('auth.login.failed')->sole();
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame(UserActivityLog::RESULT_FAILED, $row->result);
        $this->assertSame(EmailHash::make($user->email), $row->email_hash);
        $this->assertSame(UserActivityLog::CHANNEL_API, $row->channel);
    }

    public function test_failed_login_with_unknown_email_stores_hash_and_no_email(): void
    {
        $this->login('ghost@example.test', 'whatever')->assertStatus(422);

        $row = $this->authRows('auth.login.failed')->sole();
        $this->assertNull($row->user_id);
        $this->assertSame(UserActivityLog::ACTOR_GUEST, $row->actor_type);
        $this->assertSame(EmailHash::make('ghost@example.test'), $row->email_hash);
        $this->assertStringNotContainsString('ghost@example.test', UserActivityLog::query()->get()->toJson());
    }

    public function test_failed_login_response_is_identical_for_known_and_unknown_account(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $known = $this->login($user->email, 'wrong-password');
        $unknown = $this->login('ghost@example.test', 'wrong-password');

        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        $this->assertSame($known->json('errors'), $unknown->json('errors'));
    }

    public function test_lockout_records_locked_out_row_and_keeps_429_response(): void
    {
        config(['rate-limit.login.max_attempts' => 2]);
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->login($user->email, 'wrong-1');
        $this->login($user->email, 'wrong-2');
        $response = $this->login($user->email, 'secret123');

        $response->assertStatus(429)->assertHeader('Retry-After');
        $row = $this->authRows('auth.login.locked_out')->sole();
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame(UserActivityLog::RESULT_DENIED, $row->result);
        $this->assertSame(UserActivityLog::CHANNEL_API, $row->channel);
        $this->assertCount(0, $this->authRows('auth.login.succeeded'));
    }

    public function test_logout_records_identity_before_token_is_revoked(): void
    {
        $user = User::factory()->create(['name' => 'Amil Api']);
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
        $row = $this->authRows('auth.logout')->sole();
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame('Amil Api', $row->user_name);
        $this->assertSame(UserActivityLog::CHANNEL_API, $row->channel);
    }

    public function test_logout_all_records_logout_all_row(): void
    {
        $user = User::factory()->create();
        $user->createToken('other-device');
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/auth/logout-all')->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame($user->id, $this->authRows('auth.logout_all')->sole()->user_id);
        $this->assertCount(0, $this->authRows('auth.logout'));
    }

    public function test_two_factor_login_records_single_succeeded_after_correct_code(): void
    {
        $secret = (new Google2FA)->generateSecretKey();
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'two_factor_method' => 'totp',
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ]);

        $challengeToken = $this->login($user->email, 'secret123')->assertOk()->json('meta.challenge_token');

        $this->assertSame(['auth.two_factor.challenged'], $this->authRows()->pluck('activity')->all());

        $challenge = fn (string $code) => $this->postJsonApi('/api/v1/auth/two-factor-challenge', [
            'data' => ['type' => 'two-factor-challenges', 'attributes' => ['challenge_token' => $challengeToken, 'code' => $code]],
        ]);

        $challenge('000000')->assertStatus(422);
        $challenge((new Google2FA)->getCurrentOtp($secret))->assertOk();

        $this->assertSame([
            'auth.two_factor.challenged',
            'auth.two_factor.failed',
            'auth.two_factor.succeeded',
            'auth.login.succeeded',
        ], $this->authRows()->pluck('activity')->all());

        $succeeded = $this->authRows('auth.login.succeeded')->sole();
        $this->assertSame($user->id, $succeeded->user_id);
        $this->assertSame(['via' => 'two_factor'], $succeeded->metadata);
        $this->assertSame(UserActivityLog::CHANNEL_API, $succeeded->channel);
    }

    public function test_two_factor_challenge_with_unknown_token_records_guest_failure(): void
    {
        $this->postJsonApi('/api/v1/auth/two-factor-challenge', [
            'data' => ['type' => 'two-factor-challenges', 'attributes' => ['challenge_token' => 'unknown-token', 'code' => '123456']],
        ])->assertStatus(422);

        $row = $this->authRows('auth.two_factor.failed')->sole();
        $this->assertNull($row->user_id);
        $this->assertSame(UserActivityLog::ACTOR_GUEST, $row->actor_type);
        $this->assertSame(['reason_code' => 'challenge_invalid'], $row->metadata);
    }

    public function test_activity_logging_failure_does_not_break_api_login(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        // record() menelan semua exception; simulasikan kegagalan di lapisan penulisan (model/DB).
        UserActivityLog::creating(fn () => throw new RuntimeException('activity store down'));

        $this->login($user->email, 'secret123')
            ->assertOk()
            ->assertJsonPath('data.id', (string) $user->id);

        $this->assertSame(0, UserActivityLog::query()->count());
    }
}
