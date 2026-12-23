<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_notification_page_renders_in_user_language(): void
    {
        $user = User::factory()->create(['language' => 'en']);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Unread only')
            ->assertSee('var PAGE_SIZE = '.config('notification.page_size').';', false);
    }

    public function test_navbar_bell_is_configured_for_logged_in_user(): void
    {
        $user = User::factory()->create(['language' => 'id']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="notif-bell"', false)
            ->assertSee('"userId":'.$user->id, false)
            ->assertSee('"empty":"Belum ada notifikasi."', false)
            ->assertSee('assets/dist/js/notification-bell.js', false);
    }

    public function test_realtime_scripts_are_loaded_only_when_reverb_is_enabled(): void
    {
        $user = User::factory()->create();

        config(['notification.realtime.enabled' => false]);
        $this->actingAs($user)->get(route('dashboard'))->assertDontSee('assets/plugins/echo/echo.iife.js', false);

        config(['notification.realtime.enabled' => true]);
        $this->actingAs($user)->get(route('dashboard'))->assertSee('assets/plugins/echo/echo.iife.js', false);
    }

    public function test_user_can_authorize_own_private_channel_only(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => '1']);
        // phpunit.xml memakai driver `null`; channel didaftarkan ulang ke driver reverb.
        require base_path('routes/channels.php');
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-App.Models.User.'.$user->id])
            ->assertOk();

        $this->actingAs($user)
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-App.Models.User.'.$other->id])
            ->assertForbidden();
    }
}
