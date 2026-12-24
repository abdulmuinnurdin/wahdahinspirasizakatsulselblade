<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * FR-LGN-01 / AC-LGN-05 / BR-LGN-04 (docs/prd/Fix/PRD-Login.md): login web session-based
 * beserta lockout ThrottlesLogins. Alur 2FA ada di TwoFactorLoginChallengeWebTest.
 */
class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email = 'amil@example.test'): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('secret123'),
        ]);
    }

    private function failLogin(string $email, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->post('/login', ['email' => $email, 'password' => 'wrong-password']);
        }
    }

    public function test_login_page_is_accessible_for_guest(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('auth.login');
    }

    /** §25 D-06 (docs/prd/feature/09-audit-trail.md): pemberitahuan pencatatan aktivitas. */
    public function test_login_page_shows_audit_notice_in_indonesian_by_default(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSeeText('Aktivitas Anda di aplikasi ini dicatat untuk keperluan audit.');
    }

    public function test_login_page_shows_audit_notice_in_english_when_locale_is_en(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/login')
            ->assertOk()
            ->assertSeeText('Your activity in this application is recorded for audit purposes.');
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $this->actingAs($this->createUser())
            ->get('/login')
            ->assertRedirect();
    }

    public function test_login_with_valid_credentials_redirects_to_dashboard(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    /** §25 D-03: Akun Terhapus tidak bisa login lewat web. */
    public function test_soft_deleted_user_cannot_login(): void
    {
        $this->createUser()->delete();

        $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_session_of_soft_deleted_user_is_no_longer_authenticated(): void
    {
        $user = $this->createUser();
        $user->delete();

        $this->withSession(['login_web_'.sha1(SessionGuard::class) => $user->id])
            ->get('/dashboard')
            ->assertRedirect('/login');
    }

    public function test_login_with_wrong_password_stays_guest_with_error(): void
    {
        $this->createUser();

        $this->from('/login')
            ->post('/login', ['email' => 'amil@example.test', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_login_with_unknown_email_returns_same_generic_error(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'unknown@example.test', 'password' => 'secret123'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_user_is_locked_out_after_max_failed_attempts_even_with_correct_password(): void
    {
        $this->createUser();

        $this->failLogin('amil@example.test', config('rate-limit.web_login.max_attempts'));

        $response = $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            trim(explode(':seconds', __('auth.throttle'))[0]),
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_lockout_threshold_follows_config(): void
    {
        config(['rate-limit.web_login.max_attempts' => 2]);
        $this->createUser();

        $this->failLogin('amil@example.test', 2);

        $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_attempts_below_threshold_do_not_lock_out(): void
    {
        $user = $this->createUser();

        $this->failLogin('amil@example.test', config('rate-limit.web_login.max_attempts') - 1);

        $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_lockout_is_scoped_per_email(): void
    {
        $this->createUser('locked@example.test');
        $other = $this->createUser('other@example.test');

        $this->failLogin('locked@example.test', config('rate-limit.web_login.max_attempts'));

        $this->post('/login', ['email' => 'other@example.test', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($other);
    }

    public function test_lockout_expires_after_decay_window(): void
    {
        $user = $this->createUser();

        $this->failLogin('amil@example.test', config('rate-limit.web_login.max_attempts'));

        $this->travel(config('rate-limit.web_login.decay_minutes') * 60 + 1)->seconds();

        $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_resets_failed_attempt_counter(): void
    {
        $this->createUser();
        $max = config('rate-limit.web_login.max_attempts');

        $this->failLogin('amil@example.test', $max - 1);
        $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123']);
        $this->post('/logout');

        $this->failLogin('amil@example.test', $max - 1);

        $this->post('/login', ['email' => 'amil@example.test', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');
    }

    public function test_user_can_logout(): void
    {
        $this->actingAs($this->createUser())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_register_routes_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruder',
            'email' => 'intruder@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'intruder@example.test']);
    }

    public function test_login_page_does_not_show_register_link(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee(url('/register'));
    }
}
