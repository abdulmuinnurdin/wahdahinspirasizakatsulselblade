<?php

namespace Tests\Unit\Services;

use App\Http\Services\NotificationService;
use App\Models\User;
use App\Support\EncryptedId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeInAppNotification;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_present_translates_nested_param_keys_in_current_locale(): void
    {
        app()->setLocale('id');

        $presented = (new NotificationService)->present((new FakeInAppNotification)->payload());

        $this->assertSame('STR-01 (Sertifikasi) akan kadaluarsa pada 2027-01-20.', $presented['body']);
    }

    public function test_present_builds_url_with_encrypted_route_parameter(): void
    {
        $payload = (new FakeInAppNotification(linkSpec: ['route' => 'amil.show', 'encrypted' => ['amil' => 7]]))->payload();

        $url = (new NotificationService)->present($payload)['url'];

        $token = urldecode(basename(parse_url($url, PHP_URL_PATH)));
        $this->assertSame(7, EncryptedId::decode($token));
    }

    public function test_present_returns_null_url_for_route_that_no_longer_exists(): void
    {
        $payload = (new FakeInAppNotification(linkSpec: ['route' => 'route.that.was.removed']))->payload();

        $this->assertNull((new NotificationService)->present($payload)['url']);
    }

    public function test_mark_all_read_only_touches_own_notifications(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        $user->notify(new FakeInAppNotification);
        $other->notify(new FakeInAppNotification);

        (new NotificationService)->markAllRead($user);

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }
}
