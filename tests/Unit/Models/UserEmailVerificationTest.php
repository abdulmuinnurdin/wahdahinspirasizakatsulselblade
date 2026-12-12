<?php

namespace Tests\Unit\Models;

use App\Http\Services\UserService;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * OQ-LGN-03 (.prd/Fix/PRD-Login.md): link verifikasi dikirim oleh model event User,
 * bukan event Registered (self-registration dimatikan).
 */
class UserEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_implements_must_verify_email(): void
    {
        $this->assertInstanceOf(MustVerifyEmail::class, new User());
    }

    public function test_verification_notification_is_queued(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new VerifyEmailNotification());
    }

    public function test_user_created_by_admin_receives_verification_link(): void
    {
        Notification::fake();

        $user = app(UserService::class)->create([
            'name' => 'Amil Baru',
            'email' => 'amil.baru@example.test',
            'password' => 'secret123',
        ]);

        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_already_verified_user_does_not_receive_verification_link(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        Notification::assertNotSentTo($user, VerifyEmailNotification::class);
    }

    public function test_changing_email_resets_verification_and_sends_new_link(): void
    {
        $user = User::factory()->create();
        Notification::fake();

        $user->update(['email' => 'new-address@example.test']);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_updating_other_fields_keeps_verification(): void
    {
        $user = User::factory()->create();
        Notification::fake();

        $user->update(['name' => 'Nama Baru']);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }
}
