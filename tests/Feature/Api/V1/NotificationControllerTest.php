<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\FakeInAppNotification;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = ['Content-Type' => 'application/vnd.api+json', 'Accept' => 'application/vnd.api+json'];

    public function test_guest_cannot_list_notifications(): void
    {
        $this->getJson('/api/v1/notifications', self::HEADERS)->assertStatus(401);
    }

    public function test_user_lists_only_own_notifications_rendered_in_own_language(): void
    {
        $user = User::factory()->create(['language' => 'en']);
        $other = User::factory()->create();
        $user->notify(new FakeInAppNotification);
        $other->notify(new FakeInAppNotification);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/notifications', self::HEADERS);

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'notifications')
            ->assertJsonPath('data.0.attributes.notification_type', 'test.created')
            ->assertJsonPath('data.0.attributes.title', 'Reminder: your data is about to expire')
            ->assertJsonPath('data.0.attributes.resource_type', 'amils')
            ->assertJsonPath('data.0.attributes.resource_id', 7)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.unread_count', 1);

        $this->recordApiExample('v1', 'Notifications', 'List Notifications', 'GET', '/api/v1/notifications', $response);
    }

    public function test_history_follows_language_after_user_switches_it(): void
    {
        $user = User::factory()->create(['language' => 'en']);
        $user->notify(new FakeInAppNotification);
        $user->update(['language' => 'id']);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/notifications', self::HEADERS)
            ->assertJsonPath('data.0.attributes.title', 'Pengingat: data Anda akan kadaluarsa');
    }

    public function test_unread_filter_hides_read_notifications(): void
    {
        $user = User::factory()->create();
        $user->notify(new FakeInAppNotification);
        $user->notify(new FakeInAppNotification);
        $user->notifications()->first()->markAsRead();

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/notifications?filter[unread]=1', self::HEADERS)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.unread_count', 1);
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = User::factory()->create();
        $user->notify(new FakeInAppNotification);
        $id = $user->notifications()->sole()->id;

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/notifications/{$id}/read", [], self::HEADERS)
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        $this->assertNotNull($user->notifications()->sole()->read_at);
        $this->recordApiExample('v1', 'Notifications', 'Mark Notification Read', 'POST', '/api/v1/notifications/{id}/read', $response);
    }

    public function test_user_cannot_mark_notification_of_other_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $other->notify(new FakeInAppNotification);
        $id = $other->notifications()->sole()->id;

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/notifications/{$id}/read", [], self::HEADERS)
            ->assertNotFound();

        $this->assertNull($other->notifications()->sole()->read_at);
    }

    public function test_unknown_notification_id_returns_not_found(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/notifications/'.Str::uuid().'/read', [], self::HEADERS)
            ->assertNotFound();
    }

    public function test_read_all_marks_every_own_notification_as_read(): void
    {
        $user = User::factory()->create();
        $user->notify(new FakeInAppNotification);
        $user->notify(new FakeInAppNotification);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/notifications/read-all', [], self::HEADERS)
            ->assertNoContent();

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->recordApiExample('v1', 'Notifications', 'Mark All Notifications Read', 'POST', '/api/v1/notifications/read-all', $response);
    }
}
