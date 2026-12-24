<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Audit rate limit (docs/prd/Fix/PRD-Login.md §11): POST /password/email mengirim email,
 * wajib dibatasi limiter `password-reset` (config rate-limit.password_reset).
 */
class ForgotPasswordControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_for_existing_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/password/email', ['email' => $user->email])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_reset_link_request_is_rate_limited(): void
    {
        Notification::fake();
        config(['rate-limit.password_reset.max_attempts' => 2]);

        $this->post('/password/email', ['email' => 'spam@example.test']);
        $this->post('/password/email', ['email' => 'spam@example.test']);

        $this->post('/password/email', ['email' => 'spam@example.test'])
            ->assertStatus(429);
    }

    public function test_authenticated_user_cannot_access_forgot_password_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/password/reset')
            ->assertRedirect();
    }
}
