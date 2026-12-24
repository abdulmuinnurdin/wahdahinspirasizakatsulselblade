<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\EmailHash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** docs/prd/feature/09-audit-trail.md FR-ACT-02, §17.1 `auth`, BR-ACT-03/05, AC-ACT-01/02 (web). */
class AuthActivityWebTest extends TestCase
{
    use RefreshDatabase;

    private function authRows(?string $activity = null)
    {
        return UserActivityLog::query()
            ->where('category', UserActivityLog::CATEGORY_AUTH)
            ->when($activity, fn ($query) => $query->where('activity', $activity))
            ->orderBy('id')
            ->get();
    }

    private function assertNoEmailStored(string $email): void
    {
        $this->assertStringNotContainsString(
            mb_strtolower($email),
            mb_strtolower(UserActivityLog::query()->get()->toJson()),
        );
    }

    private function createUserWithTotp(): array
    {
        $secret = (new Google2FA)->generateSecretKey();

        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'two_factor_method' => 'totp',
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ]);

        return [$user, $secret];
    }

    public function test_successful_login_records_one_succeeded_row(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'], ['REMOTE_ADDR' => '10.9.8.7'])
            ->assertRedirect('/dashboard');

        $rows = $this->authRows();
        $this->assertCount(1, $rows);
        $this->assertSame('auth.login.succeeded', $rows[0]->activity);
        $this->assertSame($user->id, $rows[0]->user_id);
        $this->assertSame(UserActivityLog::ACTOR_USER, $rows[0]->actor_type);
        $this->assertSame(UserActivityLog::RESULT_SUCCESS, $rows[0]->result);
        $this->assertSame(UserActivityLog::CHANNEL_WEB, $rows[0]->channel);
        $this->assertSame('10.9.8.7', $rows[0]->ip_address);
        $this->assertSame(['via' => 'password'], $rows[0]->metadata);
        $this->assertNotNull($rows[0]->trace_id);
    }

    public function test_failed_login_for_existing_account_records_user_id_and_email_hash(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $row = $this->authRows('auth.login.failed')->sole();
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame(UserActivityLog::RESULT_FAILED, $row->result);
        $this->assertSame(EmailHash::make($user->email), $row->email_hash);
        $this->assertSame(['reason_code' => 'invalid_credentials'], $row->metadata);
        $this->assertNoEmailStored($user->email);
    }

    public function test_failed_login_with_unknown_email_stores_only_email_hash_as_guest(): void
    {
        $this->post('/login', ['email' => 'Ghost@Example.test', 'password' => 'whatever'])
            ->assertSessionHasErrors('email');

        $row = $this->authRows('auth.login.failed')->sole();
        $this->assertNull($row->user_id);
        $this->assertNull($row->user_name);
        $this->assertNull($row->organization_unit_id);
        $this->assertSame(UserActivityLog::ACTOR_GUEST, $row->actor_type);
        $this->assertSame(EmailHash::make('ghost@example.test'), $row->email_hash);
        $this->assertNoEmailStored('ghost@example.test');
    }

    public function test_failed_login_response_is_identical_for_known_and_unknown_account(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $known = $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        $known->assertSessionHasErrors(['email' => trans('auth.failed')]);
        $unknown = $this->post('/login', ['email' => 'ghost@example.test', 'password' => 'wrong-password']);
        $unknown->assertSessionHasErrors(['email' => trans('auth.failed')]);

        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        $this->assertSame($known->headers->get('Location'), $unknown->headers->get('Location'));
    }

    public function test_lockout_records_locked_out_row(): void
    {
        config(['rate-limit.web_login.max_attempts' => 2]);
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-1']);
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-2']);
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertCount(2, $this->authRows('auth.login.failed'));
        $row = $this->authRows('auth.login.locked_out')->sole();
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame(UserActivityLog::RESULT_DENIED, $row->result);
        $this->assertSame(EmailHash::make($user->email), $row->email_hash);
        $this->assertCount(0, $this->authRows('auth.login.succeeded'));
    }

    public function test_logout_keeps_actor_identity(): void
    {
        $user = User::factory()->create(['name' => 'Amil Satu']);

        $this->actingAs($user)->post('/logout')->assertRedirect();

        $this->assertGuest();
        $row = $this->authRows('auth.logout')->sole();
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame('Amil Satu', $row->user_name);
        $this->assertSame(UserActivityLog::ACTOR_USER, $row->actor_type);
    }

    public function test_two_factor_login_records_single_succeeded_after_correct_code(): void
    {
        [$user, $secret] = $this->createUserWithTotp();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route('two-factor.challenge'));

        // Langkah password: hanya challenged, belum ada login sukses.
        $this->assertSame(['auth.two_factor.challenged'], $this->authRows()->pluck('activity')->all());
        $this->assertSame(['via' => 'totp'], $this->authRows('auth.two_factor.challenged')->sole()->metadata);

        $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertRedirect('/dashboard');

        $this->assertSame([
            'auth.two_factor.challenged',
            'auth.two_factor.failed',
            'auth.two_factor.succeeded',
            'auth.login.succeeded',
        ], $this->authRows()->pluck('activity')->all());

        $failed = $this->authRows('auth.two_factor.failed')->sole();
        $this->assertSame($user->id, $failed->user_id);
        $this->assertSame(['reason_code' => 'code_invalid'], $failed->metadata);

        $succeeded = $this->authRows('auth.login.succeeded')->sole();
        $this->assertSame($user->id, $succeeded->user_id);
        $this->assertSame(['via' => 'two_factor'], $succeeded->metadata);
    }

    public function test_two_factor_challenge_without_valid_code_never_records_login_succeeded(): void
    {
        [$user] = $this->createUserWithTotp();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->post('/two-factor-challenge', ['code' => '000000']);

        $this->assertGuest();
        $this->assertCount(0, $this->authRows('auth.login.succeeded'));
        $this->assertCount(0, $this->authRows('auth.two_factor.succeeded'));
    }

    public function test_password_reset_request_is_recorded_for_known_and_unknown_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post('/password/email', ['email' => $user->email]);
        $unknown = $this->post('/password/email', ['email' => 'ghost@example.test']);

        $rows = $this->authRows('auth.password_reset.requested');
        $this->assertCount(2, $rows);
        $this->assertSame($user->id, $rows[0]->user_id);
        $this->assertSame(UserActivityLog::RESULT_SUCCESS, $rows[0]->result);
        $this->assertNull($rows[1]->user_id);
        $this->assertSame(UserActivityLog::ACTOR_GUEST, $rows[1]->actor_type);
        $this->assertSame(UserActivityLog::RESULT_FAILED, $rows[1]->result);
        $this->assertSame(['reason_code' => 'user_not_found'], $rows[1]->metadata);
        $this->assertSame(EmailHash::make('ghost@example.test'), $rows[1]->email_hash);
        $this->assertNoEmailStored($user->email);
        $this->assertNoEmailStored('ghost@example.test');
        // Response tidak berubah oleh pencatatan.
        $known->assertRedirect();
        $unknown->assertRedirect();
    }

    public function test_password_reset_completion_records_completed_and_login(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertRedirect('/dashboard');

        $this->assertSame($user->id, $this->authRows('auth.password_reset.completed')->sole()->user_id);
        $login = $this->authRows('auth.login.succeeded')->sole();
        $this->assertSame(['via' => 'password_reset'], $login->metadata);
    }

    public function test_email_verification_records_verified_row(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect();

        $this->assertSame($user->id, $this->authRows('auth.email.verified')->sole()->user_id);
    }

    public function test_activity_logging_failure_does_not_break_login(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        Schema::drop('user_activity_logs');

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_activity_logging_failure_does_not_change_failed_login_response(): void
    {
        Schema::drop('user_activity_logs');

        $this->post('/login', ['email' => 'ghost@example.test', 'password' => 'whatever'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
