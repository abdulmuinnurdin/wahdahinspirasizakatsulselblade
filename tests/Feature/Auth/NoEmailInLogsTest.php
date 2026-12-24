<?php

namespace Tests\Feature\Auth;

use App\JsonApi\JsonApi;
use App\Models\User;
use App\Support\EmailHash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\CapturesAllLogMessages;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Penjaga BR-ACT-05 revisi (docs/prd/feature/09-audit-trail.md §25 D-01): alamat email akun
 * tidak boleh tertulis di log mana pun. Login gagal / lupa password hanya mencatat
 * email_hash (HMAC, App\Support\EmailHash), sisanya user_id.
 */
class NoEmailInLogsTest extends TestCase
{
    use CapturesAllLogMessages, GrantsFullAccess, RefreshDatabase;

    private const EMAIL = 'amil.rahasia@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['audit.hash_key' => 'guard-test-key']);
        Notification::fake();
        $this->captureAllLogMessages();
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'email' => self::EMAIL,
            'password' => Hash::make('secret123'),
        ]);
    }

    private function assertNoEmailLogged(): void
    {
        $this->assertNoLogContains(self::EMAIL);
        $this->assertNoLogContains('amil.rahasia');
    }

    public function test_web_login_failure_logs_email_hash_not_email(): void
    {
        $this->createUser();

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('sendFailedLoginResponse : FAILED', ['email_hash' => EmailHash::make(self::EMAIL)]);
    }

    public function test_web_login_failure_for_unknown_account_does_not_log_email(): void
    {
        $this->post('/login', ['email' => 'Amil.Rahasia@Example.test', 'password' => 'whatever'])
            ->assertSessionHasErrors('email');

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('sendFailedLoginResponse : FAILED', ['email_hash' => EmailHash::make(self::EMAIL)]);
    }

    public function test_web_login_success_logs_user_id_not_email(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret123'])
            ->assertRedirect();

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('authenticated : SUCCESS', ['user_id' => $user->id]);
    }

    public function test_api_login_failure_logs_user_id_and_email_hash_not_email(): void
    {
        $user = $this->createUser();

        $this->call('POST', '/api/v1/auth/login', server: [
            'CONTENT_TYPE' => JsonApi::MEDIA_TYPE,
            'HTTP_ACCEPT' => JsonApi::MEDIA_TYPE,
        ], content: json_encode(['data' => ['type' => 'logins', 'attributes' => [
            'email' => self::EMAIL,
            'password' => 'wrong-password',
            'device_name' => 'phpunit',
        ]]]))->assertStatus(422);

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('handle : FAILED', [
            'user_id' => $user->id,
            'email_hash' => EmailHash::make(self::EMAIL),
        ]);
    }

    public function test_forgot_password_for_existing_account_does_not_log_email(): void
    {
        $this->createUser();

        $this->post('/password/email', ['email' => self::EMAIL])->assertSessionHas('status');

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('sendResetLinkResponse : SUCCESS', ['email_hash' => EmailHash::make(self::EMAIL)]);
    }

    public function test_forgot_password_for_unknown_account_does_not_log_email(): void
    {
        $this->post('/password/email', ['email' => self::EMAIL]);

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('sendResetLinkFailedResponse : FAILED', ['email_hash' => EmailHash::make(self::EMAIL)]);
    }

    public function test_reset_password_success_logs_user_id_not_email(): void
    {
        $user = $this->createUser();
        $token = Password::broker()->createToken($user);

        $this->post('/password/reset', [
            'token' => $token,
            'email' => self::EMAIL,
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('sendResetResponse : SUCCESS', ['user_id' => $user->id]);
    }

    public function test_reset_password_failure_does_not_log_email(): void
    {
        $this->createUser();

        $this->post('/password/reset', [
            'token' => 'invalid-token',
            'email' => self::EMAIL,
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasErrors('email');

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('sendResetFailedResponse : FAILED', ['email_hash' => EmailHash::make(self::EMAIL)]);
    }

    public function test_user_create_does_not_log_email(): void
    {
        $admin = $this->userWithPermissions(['user.view', 'user.create', 'user.update', 'user.manage']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'data' => ['type' => 'users', 'attributes' => [
                    'name' => 'Amil Rahasia', 'email' => self::EMAIL, 'password' => 'password123',
                ]],
            ], ['Content-Type' => JsonApi::MEDIA_TYPE, 'Accept' => JsonApi::MEDIA_TYPE])
            ->assertStatus(201);

        $created = User::query()->where('email', self::EMAIL)->firstOrFail();

        $this->assertNoEmailLogged();
        $this->assertSomeLogContains('create : SUCCESS', ['user_id' => $created->id]);
    }

    public function test_user_update_of_email_does_not_log_old_or_new_email(): void
    {
        $admin = $this->userWithPermissions(['user.view', 'user.create', 'user.update', 'user.manage']);
        $target = User::factory()->create(['email' => 'lama.rahasia@example.test']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}", [
                'data' => ['type' => 'users', 'id' => (string) $target->id, 'attributes' => ['email' => self::EMAIL]],
            ], ['Content-Type' => JsonApi::MEDIA_TYPE, 'Accept' => JsonApi::MEDIA_TYPE])
            ->assertStatus(200);

        $this->assertNoEmailLogged();
        $this->assertNoLogContains('lama.rahasia@example.test');
        $this->assertSomeLogContains('update : SUCCESS', ['user_id' => $target->id]);
    }
}
