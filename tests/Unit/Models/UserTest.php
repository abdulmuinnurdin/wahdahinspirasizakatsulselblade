<?php

namespace Tests\Unit\Models;

use App\Models\DeviceToken\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('names')]
    public function test_initials_uses_first_letter_of_first_two_words(string $name, string $expected): void
    {
        $user = User::factory()->make(['name' => $name]);

        $this->assertSame($expected, $user->initials());
    }

    public static function names(): array
    {
        return [
            'three words' => ['Abdul Muin Nurdin', 'AM'],
            'two words' => ['Jane Doe', 'JD'],
            'single word' => ['Madonna', 'M'],
            'extra whitespace' => ['  Abdul   Muin  ', 'AM'],
        ];
    }

    public function test_avatar_url_is_null_when_avatar_path_is_empty(): void
    {
        $user = User::factory()->make(['avatar_path' => null]);

        $this->assertNull($user->avatarUrl());
    }

    public function test_preferred_locale_follows_user_language(): void
    {
        $user = User::factory()->make(['language' => 'en']);

        $this->assertSame('en', $user->preferredLocale());
    }

    public function test_preferred_locale_falls_back_to_default_for_unsupported_language(): void
    {
        $user = User::factory()->make(['language' => 'fr']);

        $this->assertSame(config('locale.default'), $user->preferredLocale());
    }

    public function test_deleting_user_removes_registered_devices(): void
    {
        $user = User::factory()->create();
        $device = DeviceToken::factory()->create(['user_id' => $user->id]);

        $user->delete();

        $this->assertModelMissing($device);
    }
}
