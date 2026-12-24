<?php

namespace Tests\Unit\Services;

use App\Http\Services\AuditService;
use App\Http\Services\UserService;
use App\Models\Amil\Amil;
use App\Models\AuditLog\AuditLog;
use App\Models\User;
use App\Support\AuditSensitiveData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/** Audit User (FR-ACT-05) dan soft delete User (docs/prd/feature/09-audit-trail.md §25 D-03, ADR 0001). */
class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): UserService
    {
        return $this->app->make(UserService::class);
    }

    public function test_create_records_user_created_audit_with_email_marker_only(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $user = $this->service()->create(['name' => 'Siti Baru', 'email' => 'siti@example.test', 'password' => 'rahasia-123']);

        $log = AuditLog::query()->where('event', 'user.created')->sole();
        $this->assertSame($user->id, (int) $log->auditable_id);
        $this->assertSame($user->id, $log->subject_user_id);
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertNull($log->old_values);
        $this->assertSame(['name' => 'Siti Baru', 'email' => AuditSensitiveData::MASK], $log->new_values);
        $this->assertNoAccountSecretsStored(['siti@example.test', 'rahasia-123']);
    }

    public function test_update_records_only_changed_fields_with_previous_values(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create(['name' => 'Nama Lama', 'email' => 'tetap@example.test']);
        $this->actingAs($admin);

        $this->service()->update($target, ['name' => 'Nama Baru', 'email' => 'tetap@example.test']);

        $log = AuditLog::query()->where('event', 'user.updated')->sole();
        $this->assertSame($target->id, $log->subject_user_id);
        $this->assertSame(['name' => 'Nama Lama'], $log->old_values);
        $this->assertSame(['name' => 'Nama Baru'], $log->new_values);
    }

    public function test_update_of_email_stores_marker_not_the_addresses(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create(['email' => 'lama@example.test']);
        $this->actingAs($admin);

        $this->service()->update($target, ['name' => $target->name, 'email' => 'baru@example.test']);

        $log = AuditLog::query()->where('event', 'user.updated')->sole();
        $this->assertSame(['email' => AuditSensitiveData::MASK], $log->old_values);
        $this->assertSame(['email' => AuditSensitiveData::MASK], $log->new_values);
        $this->assertNoAccountSecretsStored(['lama@example.test', 'baru@example.test']);
    }

    public function test_update_with_new_password_records_password_changed_without_values(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create();
        $this->actingAs($admin);

        $this->service()->update($target, ['name' => $target->name, 'email' => $target->email, 'password' => 'password-baru-1']);

        $log = AuditLog::query()->where('event', 'user.password_changed')->sole();
        $this->assertSame($target->id, $log->subject_user_id);
        $this->assertNull($log->old_values);
        $this->assertNull($log->new_values);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'user.updated']);
        $this->assertNoAccountSecretsStored(['password-baru-1']);
    }

    public function test_update_without_changes_records_no_audit(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create();
        $this->actingAs($admin);

        $this->service()->update($target, ['name' => $target->name, 'email' => $target->email]);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_update_rolls_back_when_audit_fails(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create(['name' => 'Nama Lama']);
        $this->actingAs($admin);
        $this->mock(AuditService::class, function ($mock) {
            $mock->shouldReceive('log')->once()->andThrow(new RuntimeException('audit down'));
        });

        try {
            $this->service()->update($target, ['name' => 'Nama Baru']);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('audit down', $e->getMessage());
        }

        $this->assertSame('Nama Lama', $target->fresh()->name);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_delete_soft_deletes_user_and_keeps_the_row(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create();
        $this->actingAs($admin);

        $this->service()->delete($target, $admin);

        $this->assertSoftDeleted($target);
        $this->assertNull(User::query()->find($target->id));
        $this->assertNotNull(User::withTrashed()->find($target->id));
    }

    public function test_delete_revokes_all_sanctum_tokens_of_the_user(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create();
        $target->createToken('android');
        $target->createToken('web');
        $admin->createToken('admin-device');
        $this->actingAs($admin);

        $this->service()->delete($target, $admin);

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id, 'tokenable_type' => User::class]);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $admin->id]);
    }

    public function test_delete_removes_database_sessions_of_the_user(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create();
        $target = User::factory()->create();
        $this->insertSession('target-session', $target->id);
        $this->insertSession('admin-session', $admin->id);
        $this->actingAs($admin);

        $this->service()->delete($target, $admin);

        $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'admin-session']);
    }

    public function test_delete_records_user_deleted_audit_without_email(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Satu']);
        $target = User::factory()->create(['name' => 'Budi Terhapus', 'email' => 'budi@example.test']);
        $this->actingAs($admin);

        $this->service()->delete($target, $admin);

        $log = AuditLog::query()->where('event', 'user.deleted')->sole();
        $this->assertSame(User::class, $log->auditable_type);
        $this->assertSame($target->id, (int) $log->auditable_id);
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($target->id, $log->subject_user_id);
        $this->assertSame('Budi Terhapus', $log->subject_user_name);
        $this->assertSame('Budi Terhapus', $log->old_values['name']);
        $this->assertNotNull($log->new_values['deleted_at']);
        $this->assertStringNotContainsString('budi@example.test', json_encode([$log->old_values, $log->new_values]));
    }

    public function test_delete_rolls_back_soft_delete_and_tokens_when_audit_fails(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create();
        $target->createToken('android');
        $this->actingAs($admin);
        $this->mock(AuditService::class, function ($mock) {
            $mock->shouldReceive('log')->once()->andThrow(new RuntimeException('audit down'));
        });

        try {
            $this->service()->delete($target, $admin);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('audit down', $e->getMessage());
        }

        $this->assertNotSoftDeleted($target);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $target->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_delete_is_rejected_for_user_linked_to_amil(): void
    {
        $admin = User::factory()->create();
        $amil = Amil::factory()->create();
        $this->actingAs($admin);

        try {
            $this->service()->delete($amil->user, $admin);
            $this->fail('Expected HttpResponseException was not thrown.');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        $this->assertNotSoftDeleted($amil->user);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /** BR-ACT-05: email/telepon dan password tidak boleh tersimpan di baris audit mana pun. */
    private function assertNoAccountSecretsStored(array $plainValues): void
    {
        foreach (AuditLog::query()->get() as $log) {
            $stored = json_encode([$log->old_values, $log->new_values]);

            foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'] as $field) {
                $this->assertStringNotContainsString('"'.$field.'"', $stored);
            }

            foreach ($plainValues as $value) {
                $this->assertStringNotContainsString($value, $stored);
            }
        }
    }

    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }
}
