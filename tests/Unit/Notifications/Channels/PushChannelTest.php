<?php

namespace Tests\Unit\Notifications\Channels;

use App\Contracts\PushGatewayContract;
use App\Exceptions\InvalidPushTokenException;
use App\Exceptions\PushGatewayException;
use App\Models\DeviceToken\DeviceToken;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\FakeInAppNotification;
use Tests\TestCase;

class PushChannelTest extends TestCase
{
    use RefreshDatabase;

    private function notification(): FakeInAppNotification
    {
        $notification = new FakeInAppNotification;
        $notification->id = (string) Str::uuid();

        return $notification;
    }

    public function test_push_is_sent_to_every_device_with_text_in_recipient_language(): void
    {
        app()->setLocale('en');
        $user = User::factory()->create(['language' => 'id']);
        $tokens = DeviceToken::factory()->count(2)->create(['user_id' => $user->id])->pluck('token')->all();
        $notification = $this->notification();
        app()->setLocale($user->preferredLocale());

        $gateway = $this->mock(PushGatewayContract::class);
        foreach ($tokens as $token) {
            $gateway->shouldReceive('send')->once()->with(
                $token,
                ['title' => 'Pengingat: data Anda akan kadaluarsa', 'body' => 'STR-01 (Sertifikasi) akan kadaluarsa pada 2027-01-20.'],
                ['notification_id' => $notification->id, 'type' => 'test.created', 'resource_type' => 'amils', 'resource_id' => '7'],
            );
        }

        app(PushChannel::class)->send($user, $notification);
    }

    public function test_rejected_token_is_removed_and_not_retried(): void
    {
        $user = User::factory()->create();
        $device = DeviceToken::factory()->create(['user_id' => $user->id]);
        $this->mock(PushGatewayContract::class)->shouldReceive('send')->once()->andThrow(new InvalidPushTokenException('UNREGISTERED'));

        app(PushChannel::class)->send($user, $this->notification());

        $this->assertModelMissing($device);
    }

    public function test_temporary_failure_on_every_device_is_rethrown_for_retry(): void
    {
        $user = User::factory()->create();
        DeviceToken::factory()->create(['user_id' => $user->id]);
        $this->mock(PushGatewayContract::class)->shouldReceive('send')->andThrow(new PushGatewayException('timeout'));

        $this->expectException(PushGatewayException::class);

        app(PushChannel::class)->send($user, $this->notification());
    }

    public function test_partial_failure_is_not_retried_to_avoid_duplicate_push(): void
    {
        $user = User::factory()->create();
        [$ok, $failing] = DeviceToken::factory()->count(2)->create(['user_id' => $user->id])->all();
        $gateway = $this->mock(PushGatewayContract::class);
        $gateway->shouldReceive('send')->with($ok->token, \Mockery::any(), \Mockery::any())->once();
        $gateway->shouldReceive('send')->with($failing->token, \Mockery::any(), \Mockery::any())->once()->andThrow(new PushGatewayException('timeout'));

        app(PushChannel::class)->send($user, $this->notification());

        $this->assertModelExists($failing);
    }
}
