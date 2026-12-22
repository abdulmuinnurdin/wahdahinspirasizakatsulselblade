<?php

namespace Tests\Unit\JsonApi;

use App\JsonApi\Serializers\UserActivityLogSerializer;
use App\Models\Mustahik\Mustahik;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Teks siap tampil tab Aktivitas User (FR-ACT-06): kalimat, Pelaku, Data Terkait, label. */
class UserActivityLogSerializerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');
    }

    public function test_created_at_is_formatted_as_local_datetime(): void
    {
        $attributes = $this->serialize(['created_at' => '2026-12-15 07:12:00']);

        $this->assertSame('2026-12-15 07:12:00', $attributes['created_at']);
        $this->assertSame('15 Desember 2026, 15:12', $attributes['created_at_formatted']);
    }

    public function test_deleted_user_gets_deleted_marker(): void
    {
        $user = User::factory()->create(['name' => 'Admin Lama']);
        $user->delete();

        $attributes = $this->serialize(['user_id' => $user->id, 'user_name' => 'Admin Lama']);

        $this->assertTrue($attributes['user_deleted']);
        $this->assertSame('Admin Lama (dihapus)', $attributes['user_display_name']);
    }

    public function test_system_actor_is_shown_as_sistem(): void
    {
        $log = UserActivityLog::factory()->system()->make();

        $this->assertSame('Sistem', UserActivityLogSerializer::resource($log)['attributes']['user_display_name']);
    }

    public function test_unknown_guest_gets_guest_label(): void
    {
        $log = UserActivityLog::factory()->failedLogin()->make();
        $attributes = UserActivityLogSerializer::resource($log)['attributes'];

        $this->assertSame('Tamu / tidak dikenal', $attributes['user_display_name']);
        $this->assertSame('Login gagal', $attributes['activity_description']);
        $this->assertSame('Gagal', $attributes['result_label']);
        $this->assertSame('Autentikasi', $attributes['category_label']);
        $this->assertArrayNotHasKey('email_hash', $attributes);
    }

    public function test_english_locale_translates_sentence_and_labels(): void
    {
        app()->setLocale('en');
        $log = UserActivityLog::factory()->system()->make(['menu_key' => 'donatur.index']);
        $attributes = UserActivityLogSerializer::resource($log)['attributes'];

        $this->assertSame('Opened the '.__('donatur.menu', [], 'en').' menu', $attributes['activity_description']);
        $this->assertSame('System', $attributes['user_display_name']);
        $this->assertSame('Success', $attributes['result_label']);
    }

    public function test_subject_label_combines_module_and_id(): void
    {
        $attributes = $this->serialize([
            'category' => UserActivityLog::CATEGORY_RECORD,
            'activity' => 'record.viewed',
            'subject_type' => Mustahik::class,
            'subject_id' => 12,
        ]);

        $this->assertSame('Mustahik #12', $attributes['subject_label']);
        $this->assertSame('Melihat detail Mustahik #12', $attributes['activity_description']);
    }

    public function test_unknown_activity_falls_back_to_activity_name(): void
    {
        $this->assertSame('custom.something', $this->serialize(['activity' => 'custom.something'])['activity_description']);
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('actionSentences')]
    public function test_action_sentence_is_built_from_method_and_route(array $overrides, string $expected): void
    {
        $attributes = $this->serialize(['category' => UserActivityLog::CATEGORY_ACTION, 'activity' => 'action.performed', 'menu_key' => null] + $overrides);

        $this->assertSame($expected, $attributes['activity_description']);
    }

    public static function actionSentences(): array
    {
        return [
            'create collection' => [['http_method' => 'POST', 'route' => '/api/v1/mustahiks'], 'Menambah Mustahik'],
            'update with subject' => [['http_method' => 'PATCH', 'route' => '/api/v1/mustahiks/{mustahik}', 'subject_type' => Mustahik::class, 'subject_id' => 3], 'Mengubah Mustahik'],
            'delete nested' => [['http_method' => 'DELETE', 'route' => '/api/v1/amils/{amil}/addresses/{address}'], 'Menghapus Alamat'],
            'create nested' => [['http_method' => 'POST', 'route' => '/api/v1/amils/{amil}/addresses'], 'Menambah Alamat'],
            'action endpoint' => [['http_method' => 'POST', 'route' => '/api/v1/amils/{amil}/activate'], 'Menjalankan aksi Activate pada Amil'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    private function serialize(array $overrides): array
    {
        $log = UserActivityLog::factory()->create($overrides)->load(['user', 'organizationUnit']);

        return UserActivityLogSerializer::resource($log)['attributes'];
    }
}
