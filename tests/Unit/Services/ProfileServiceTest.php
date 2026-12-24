<?php

namespace Tests\Unit\Services;

use App\Http\Services\AuditService;
use App\Http\Services\ProfileService;
use App\Models\AuditLog\AuditLog;
use App\Models\User;
use App\Support\AuditSensitiveData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/** Audit ubah profil sendiri (docs/prd/feature/09-audit-trail.md FR-ACT-05, §17.2 Profil). */
class ProfileServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ProfileService
    {
        return $this->app->make(ProfileService::class);
    }

    public function test_update_records_profile_updated_with_previous_values_of_changed_fields(): void
    {
        $user = User::factory()->create(['name' => 'Nama Lama', 'email' => 'saya@example.test']);
        $this->actingAs($user);

        $this->service()->update($user, ['name' => 'Nama Baru', 'email' => 'saya@example.test']);

        $log = AuditLog::query()->where('event', 'user.profile.updated')->sole();
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($user->id, $log->subject_user_id);
        $this->assertSame(['name' => 'Nama Lama'], $log->old_values);
        $this->assertSame(['name' => 'Nama Baru'], $log->new_values);
    }

    public function test_update_of_email_stores_marker_not_the_addresses(): void
    {
        $user = User::factory()->create(['email' => 'lama@example.test']);
        $this->actingAs($user);

        $this->service()->update($user, ['name' => $user->name, 'email' => 'baru@example.test']);

        $log = AuditLog::query()->where('event', 'user.profile.updated')->sole();
        $this->assertSame(['email' => AuditSensitiveData::MASK], $log->old_values);
        $this->assertSame(['email' => AuditSensitiveData::MASK], $log->new_values);
        $stored = json_encode([$log->old_values, $log->new_values]);
        $this->assertStringNotContainsString('lama@example.test', $stored);
        $this->assertStringNotContainsString('baru@example.test', $stored);
    }

    public function test_changing_own_password_records_password_changed_without_values(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->service()->update($user, ['name' => $user->name, 'email' => $user->email, 'password' => 'password-baru-1']);

        $this->assertTrue(Hash::check('password-baru-1', $user->fresh()->password));
        $log = AuditLog::query()->where('event', 'user.password_changed')->sole();
        $this->assertSame($user->id, $log->subject_user_id);
        $this->assertNull($log->old_values);
        $this->assertNull($log->new_values);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'user.profile.updated']);
    }

    public function test_update_without_changes_records_no_audit(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->service()->update($user, ['name' => $user->name, 'email' => $user->email, 'password' => null]);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_update_rolls_back_when_audit_fails(): void
    {
        $user = User::factory()->create(['name' => 'Nama Lama']);
        $this->actingAs($user);
        $this->mock(AuditService::class, function ($mock) {
            $mock->shouldReceive('log')->once()->andThrow(new RuntimeException('audit down'));
        });

        try {
            $this->service()->update($user, ['name' => 'Nama Baru', 'email' => $user->email]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('audit down', $e->getMessage());
        }

        $this->assertSame('Nama Lama', $user->fresh()->name);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
