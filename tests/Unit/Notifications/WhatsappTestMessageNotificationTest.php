<?php

namespace Tests\Unit\Notifications;

use App\Contracts\WhatsappGatewayContract;
use App\Exceptions\WhatsappGatewayException;
use App\Models\Amil\Amil;
use App\Models\User;
use App\Notifications\Channels\WhatsappChannel;
use App\Notifications\WhatsappTestMessageNotification;
use App\Support\TraceId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\Concerns\CapturesLogChannels;
use Tests\TestCase;

class WhatsappTestMessageNotificationTest extends TestCase
{
    use CapturesLogChannels, RefreshDatabase;

    protected function tearDown(): void
    {
        TraceId::clear();

        parent::tearDown();
    }

    public function test_notification_is_queued_and_routed_to_whatsapp_channel(): void
    {
        $notification = new WhatsappTestMessageNotification;

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame([WhatsappChannel::class], $notification->via(User::factory()->make()));
    }

    public function test_retry_uses_configured_backoff_not_instant_retry(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $user->notify(new WhatsappTestMessageNotification);

        Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job) {
            return $job->tries === 3 && $job->backoff() === [10, 30, 60];
        });
    }

    public function test_notification_is_sent_to_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $user->notify(new WhatsappTestMessageNotification);

        Notification::assertSentTo($user, WhatsappTestMessageNotification::class, fn ($notification, array $channels) => $channels === [WhatsappChannel::class]);
    }

    public function test_message_text_comes_from_translations(): void
    {
        $user = User::factory()->make();
        $notification = new WhatsappTestMessageNotification;

        App::setLocale('id');
        $this->assertSame(__('notification.whatsapp.test_message', ['app' => config('app.name')]), $notification->toWhatsapp($user));
        $this->assertStringContainsString('Tes notifikasi WhatsApp', $notification->toWhatsapp($user));

        App::setLocale('en');
        $this->assertStringContainsString('WhatsApp notification test', $notification->toWhatsapp($user));
    }

    public function test_notify_delivers_through_gateway_contract_to_amil_whatsapp_number(): void
    {
        $user = User::factory()->create();
        Amil::factory()->for($user)->withWhatsappNumber('6281234567890')->create();

        $this->mock(WhatsappGatewayContract::class, function (MockInterface $mock) {
            $mock->shouldReceive('send')->once()->with('6281234567890', \Mockery::type('string'));
        });

        $user->notify(new WhatsappTestMessageNotification);
    }

    public function test_failed_escalates_to_urgent_with_original_trace_id(): void
    {
        $this->captureLogChannels('urgent');
        TraceId::set('trace-origin');
        $notification = new WhatsappTestMessageNotification;
        TraceId::set('trace-worker');

        $notification->failed(new WhatsappGatewayException('retry habis'));

        $this->assertLogged('urgent', 'error', 'failed : retry habis', 'trace-origin');
    }
}
