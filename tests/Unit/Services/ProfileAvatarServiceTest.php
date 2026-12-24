<?php

namespace Tests\Unit\Services;

use App\Http\Services\AuditService;
use App\Http\Services\ProfileAvatarService;
use App\Models\AuditLog\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** Audit avatar akun (docs/prd/feature/09-audit-trail.md FR-ACT-05, §17.2 Profil). */
class ProfileAvatarServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('upload.categories.image.disk'));
    }

    private function service(): ProfileAvatarService
    {
        return $this->app->make(ProfileAvatarService::class);
    }

    private function userWithAvatar(): User
    {
        $user = User::factory()->create(['avatar_path' => 'profile-avatars/lama.jpg']);
        Storage::disk(config('upload.categories.image.disk'))->put('profile-avatars/lama.jpg', 'old');

        return $user;
    }

    public function test_replace_with_audit_records_avatar_updated_and_deletes_old_file(): void
    {
        $user = $this->userWithAvatar();
        $this->actingAs($user);

        $fresh = $this->service()->replace($user, UploadedFile::fake()->image('baru.jpg', 400, 400), audit: true);

        $log = AuditLog::query()->where('event', 'user.avatar.updated')->sole();
        $this->assertSame($user->id, $log->subject_user_id);
        $this->assertSame(['avatar_path' => 'profile-avatars/lama.jpg'], $log->old_values);
        $this->assertSame(['avatar_path' => $fresh->avatar_path], $log->new_values);
        Storage::disk(config('upload.categories.image.disk'))->assertMissing('profile-avatars/lama.jpg');
        Storage::disk(config('upload.categories.image.disk'))->assertExists($fresh->avatar_path);
    }

    public function test_remove_with_audit_records_avatar_removed(): void
    {
        $user = $this->userWithAvatar();
        $this->actingAs($user);

        $this->service()->remove($user, audit: true);

        $log = AuditLog::query()->where('event', 'user.avatar.removed')->sole();
        $this->assertSame($user->id, $log->subject_user_id);
        $this->assertSame(['avatar_path' => 'profile-avatars/lama.jpg'], $log->old_values);
        $this->assertSame(['avatar_path' => null], $log->new_values);
        Storage::disk(config('upload.categories.image.disk'))->assertMissing('profile-avatars/lama.jpg');
    }

    public function test_remove_without_avatar_records_no_audit(): void
    {
        $user = User::factory()->create(['avatar_path' => null]);
        $this->actingAs($user);

        $this->service()->remove($user, audit: true);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    /** Pemanggil Amil mencatat amil.avatar.* sendiri, jadi tanpa flag tidak ada audit ganda. */
    public function test_replace_without_audit_flag_records_no_user_audit(): void
    {
        $user = $this->userWithAvatar();
        $this->actingAs($user);

        $this->service()->replace($user, UploadedFile::fake()->image('baru.jpg', 400, 400), 'amil-avatars');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_replace_rolls_back_and_keeps_old_file_when_audit_fails(): void
    {
        $user = $this->userWithAvatar();
        $this->actingAs($user);
        $this->mock(AuditService::class, function ($mock) {
            $mock->shouldReceive('log')->once()->andThrow(new RuntimeException('audit down'));
        });

        try {
            $this->service()->replace($user, UploadedFile::fake()->image('baru.jpg', 400, 400), audit: true);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('audit down', $e->getMessage());
        }

        $this->assertSame('profile-avatars/lama.jpg', $user->fresh()->avatar_path);
        $this->assertSame('profile-avatars/lama.jpg', $user->avatar_path);
        $this->assertDatabaseCount('audit_logs', 0);
        $files = Storage::disk(config('upload.categories.image.disk'))->allFiles();
        $this->assertSame(['profile-avatars/lama.jpg'], $files);
    }
}
