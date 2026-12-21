<?php

namespace Tests\Unit\Notifications;

use App\Models\DeviceToken\DeviceToken;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Support\Facades\Event;
use Tests\Support\FakeInAppNotification;
use Tests\TestCase;

class InAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipient_gets_database_and_broadcast_channels(): void
    {
        $user = User::factory()->create();

        $this->assertSame(['database', 'broadcast'], (new FakeInAppNotification)->via($user));
    }

    public function test_user_with_registered_device_also_gets_push_channel(): void
    {
        $user = User::factory()->create();
        DeviceToken::factory()->create(['user_id' => $user->id]);

        $this->assertSame(['database', 'broadcast', PushChannel::class], (new FakeInAppNotification)->via($user));
    }

    public function test_actor_does_not_receive_own_notification(): void
    {
        $user = User::factory()->create();

        $this->assertSame([], (new FakeInAppNotification(actorId: $user->id))->via($user));
    }

    public function test_deleted_account_does_not_receive_notification(): void
    {
        $deleted = new class
        {
            public function getKey(): int
            {
                return 99;
            }

            public function trashed(): bool
            {
                return true;
            }
        };

        $this->assertSame([], (new FakeInAppNotification)->via($deleted));
    }

    public function test_database_row_stores_translation_keys_not_rendered_text(): void
    {
        $user = User::factory()->create(['language' => 'id']);

        $user->notify(new FakeInAppNotification);

        $notification = $user->notifications()->sole();
        $this->assertSame('test.created', $notification->type);
        $this->assertSame('hr.expiry_reminder.body', $notification->data['body']['key']);
        $this->assertSame(['key' => 'hr.expiry_reminder.source_certification'], $notification->data['body']['params']['source']);
    }

    public function test_broadcast_is_rendered_in_recipient_language(): void
    {
        Event::fake([BroadcastNotificationCreated::class]);
        app()->setLocale('id');
        $user = User::factory()->create(['language' => 'en']);

        $user->notify(new FakeInAppNotification);

        Event::assertDispatched(BroadcastNotificationCreated::class, function (BroadcastNotificationCreated $event) {
            $payload = $event->broadcastWith();

            return $payload['type'] === 'test.created'
                && $payload['title'] === 'Reminder: your data is about to expire'
                && $payload['body'] === 'STR-01 (Certification) will expire on 2027-01-20.'
                && $payload['resource_id'] === 7;
        });
    }
}
