<?php

namespace Tests\Unit\Notifications;

use App\Contracts\WhatsappGatewayContract;
use App\Exceptions\WhatsappGatewayException;
use App\Models\Amil\Amil;
use App\Models\User;
use App\Notifications\Channels\WhatsappChannel;
use App\Notifications\WhatsappTestMessageNotification;
use App\Support\TraceId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\Concerns\CapturesLogChannels;
use Tests\TestCase;

class WhatsappChannelTest extends TestCase
{
    use CapturesLogChannels, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->captureLogChannels('api', 'urgent');
        TraceId::set('trace-origin');
    }

    protected function tearDown(): void
    {
        TraceId::clear();

        parent::tearDown();
    }

    private function amilUser(?string $whatsappNumber = '6281234567890'): User
    {
        $user = User::factory()->create();
        Amil::factory()->for($user)->create(['whatsapp_number' => $whatsappNumber]);

        return $user;
    }

    public function test_channel_sends_message_through_gateway_contract_and_logs_success(): void
    {
        Http::fake();
        $user = $this->amilUser();
        $notification = new WhatsappTestMessageNotification;

        $gateway = $this->mock(WhatsappGatewayContract::class, function (MockInterface $mock) use ($user, $notification) {
            $mock->shouldReceive('send')->once()->with('6281234567890', $notification->toWhatsapp($user));
        });

        (new WhatsappChannel($gateway))->send($user, $notification);

        Http::assertNothingSent();
        $this->assertLogged('api', 'info', 'send : SUCCESS', 'trace-origin');
    }

    public function test_channel_skips_when_notifiable_has_no_whatsapp_number(): void
    {
        $user = $this->amilUser(null);

        $gateway = $this->mock(WhatsappGatewayContract::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('send');
        });

        (new WhatsappChannel($gateway))->send($user, new WhatsappTestMessageNotification);

        $this->assertLogged('api', 'info', 'SKIPPED no whatsapp number');
    }

    public function test_channel_skips_user_without_amil_profile(): void
    {
        $user = User::factory()->create();

        $gateway = $this->mock(WhatsappGatewayContract::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('send');
        });

        (new WhatsappChannel($gateway))->send($user, new WhatsappTestMessageNotification);

        $this->assertLogged('api', 'info', 'SKIPPED no whatsapp number');
    }

    public function test_channel_logs_failure_to_api_and_rethrows_for_queue_retry(): void
    {
        $user = $this->amilUser();

        $gateway = $this->mock(WhatsappGatewayContract::class, function (MockInterface $mock) {
            $mock->shouldReceive('send')->once()->andThrow(new WhatsappGatewayException('gateway down'));
        });

        $this->expectException(WhatsappGatewayException::class);

        try {
            (new WhatsappChannel($gateway))->send($user, new WhatsappTestMessageNotification);
        } finally {
            $this->assertLogged('api', 'error', 'send : FAILED', 'trace-origin');
        }
    }

    public function test_channel_restores_trace_id_captured_when_notification_was_created(): void
    {
        $user = $this->amilUser();
        $notification = new WhatsappTestMessageNotification;
        TraceId::set('trace-worker-new');

        $gateway = $this->mock(WhatsappGatewayContract::class, function (MockInterface $mock) {
            $mock->shouldReceive('send')->once();
        });

        (new WhatsappChannel($gateway))->send($user, $notification);

        $this->assertSame('trace-origin', TraceId::current());
        $this->assertLogged('api', 'info', 'send : SUCCESS', 'trace-origin');
    }
}
