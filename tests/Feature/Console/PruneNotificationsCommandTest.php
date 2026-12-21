<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeInAppNotification;
use Tests\TestCase;

class PruneNotificationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_older_than_retention_are_deleted_read_or_not(): void
    {
        config(['notification.retention_days' => 365]);
        $user = User::factory()->create();

        $this->travelTo(now()->subDays(366));
        $user->notify(new FakeInAppNotification);
        $user->notify(new FakeInAppNotification);
        $user->notifications()->first()->markAsRead();
        $this->travelBack();

        $this->travelTo(now()->subDays(364));
        $user->notify(new FakeInAppNotification);
        $this->travelBack();

        $this->artisan('notifications:prune')->assertSuccessful();

        $this->assertSame(1, $user->notifications()->count());
    }
}
