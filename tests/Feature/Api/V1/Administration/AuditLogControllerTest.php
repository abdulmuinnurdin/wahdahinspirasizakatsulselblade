<?php

namespace Tests\Feature\Api\V1\Administration;

use App\Http\Services\AuditService;
use App\Models\Amil\Amil;
use App\Models\AuditLog\AuditLog;
use App\Models\Mustahik\Mustahik;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    public function test_guest_cannot_list_audit_logs(): void
    {
        $this->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_list_audit_logs(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_list_audit_logs(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $amil = Amil::factory()->create();
        app(AuditService::class)->log('amil.created', $amil, null, ['full_name' => $amil->full_name]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.event', 'amil.created');

        $this->recordApiExample('v1', 'Audit Logs', 'List Audit Logs', 'GET', '/api/v1/audit-logs', $response);
    }

    public function test_can_filter_by_event(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $amilA = Amil::factory()->create();
        $amilB = Amil::factory()->create();
        app(AuditService::class)->log('amil.created', $amilA, null, []);
        app(AuditService::class)->log('amil.updated', $amilB, [], []);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs?filter[event]=amil.created', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_sensitive_values_are_replaced_by_change_notes(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $user->update(['name' => 'Admin Satu', 'language' => 'id']);
        $mustahik = Mustahik::factory()->create();
        $this->actingAs($user);
        app(AuditService::class)->log(
            'mustahik.updated', $mustahik,
            ['name' => 'Lama', 'nik' => '7371000000000001'],
            ['name' => 'Baru', 'nik' => '7371000000000002'],
        );

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.attributes.old_values', ['name' => 'Lama'])
            ->assertJsonPath('data.0.attributes.new_values', ['name' => 'Baru'])
            ->assertJsonPath('data.0.attributes.sensitive_changes', ["NIK pada ID {$mustahik->id} telah diubah oleh Admin Satu"]);
    }

    /** Baris lama tersimpan sebelum masking ada: isi tabel tetap, tapi nilainya tidak boleh tampil. */
    public function test_sensitive_values_stored_by_older_versions_are_not_exposed(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        AuditLog::factory()->create([
            'event' => 'mustahik.updated',
            'old_values' => ['nik' => '7371000000000001', 'phone' => '081111111111'],
            'new_values' => ['nik' => '7371000000000002', 'phone' => '082222222222'],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.attributes.old_values', null)
            ->assertJsonCount(2, 'data.0.attributes.sensitive_changes');

        foreach (['7371000000000001', '7371000000000002', '081111111111', '082222222222'] as $secret) {
            $this->assertStringNotContainsString($secret, $response->getContent());
        }
    }

    public function test_no_store_route_is_registered(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/audit-logs', [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);
    }

    /** §25 D-03: Pelaku/Subjek yang sudah Akun Terhapus tetap tampil, dengan penanda "(dihapus)". */
    public function test_deleted_actor_and_subject_are_marked_in_list(): void
    {
        $viewer = $this->userWithPermissions(['audit-log.view']);
        $actor = User::factory()->create(['name' => 'Admin Lama']);
        $subject = User::factory()->create(['name' => 'Budi Lama']);
        $this->actingAs($actor);
        app(AuditService::class)->log('user.updated', $subject, ['name' => 'B'], ['name' => 'Budi Lama'], subjectUserId: $subject->id);
        $actor->delete();
        $subject->delete();

        $response = $this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.attributes.actor_id', $actor->id)
            ->assertJsonPath('data.0.attributes.actor_name', 'Admin Lama')
            ->assertJsonPath('data.0.attributes.actor_deleted', true)
            ->assertJsonPath('data.0.attributes.actor_display_name', 'Admin Lama (dihapus)')
            ->assertJsonPath('data.0.attributes.subject_user_id', $subject->id)
            ->assertJsonPath('data.0.attributes.subject_user_deleted', true)
            ->assertJsonPath('data.0.attributes.subject_user_display_name', 'Budi Lama (dihapus)');
    }

    public function test_active_actor_is_not_marked_as_deleted(): void
    {
        $viewer = $this->userWithPermissions(['audit-log.view']);
        $viewer->update(['name' => 'Admin Aktif']);
        $amil = Amil::factory()->create();
        $this->actingAs($viewer);
        app(AuditService::class)->log('amil.created', $amil, null, []);

        $response = $this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.attributes.actor_deleted', false)
            ->assertJsonPath('data.0.attributes.actor_display_name', 'Admin Aktif')
            ->assertJsonPath('data.0.attributes.subject_user_display_name', null);
    }

    public function test_deleted_marker_follows_english_locale(): void
    {
        $viewer = $this->userWithPermissions(['audit-log.view']);
        $viewer->update(['language' => 'en']);
        $actor = User::factory()->create(['name' => 'Old Admin']);
        $amil = Amil::factory()->create();
        $this->actingAs($actor);
        app(AuditService::class)->log('amil.created', $amil, null, []);
        $actor->delete();

        $this->actingAs($viewer, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.0.attributes.actor_display_name', 'Old Admin (deleted)');
    }

    /** FR-ACT-06: detail per field (sebelum → sesudah) tanpa field sensitif. */
    public function test_changes_list_each_field_before_and_after_without_sensitive_fields(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        AuditLog::factory()->create([
            'event' => 'mustahik.updated',
            'auditable_type' => Mustahik::class,
            'old_values' => ['name' => 'Lama', 'nik' => '[HIDDEN]', 'removed' => 'x'],
            'new_values' => ['name' => 'Baru', 'nik' => '[HIDDEN]', 'status' => 'active'],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertOk()
            ->assertJsonPath('data.0.attributes.auditable_type_label', 'Mustahik')
            ->assertJsonPath('data.0.attributes.changes', [
                ['field' => 'name', 'old' => 'Lama', 'new' => 'Baru'],
                ['field' => 'status', 'old' => null, 'new' => 'active'],
                ['field' => 'removed', 'old' => 'x', 'new' => null],
            ]);
    }

    /** Tautan dari tab Aktivitas User lewat trace_id (FR-ACT-06). */
    public function test_can_filter_by_trace_id(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $traceId = '0d8a3b6e-7f21-4c55-9a0e-5b4c3d2e1f00';
        AuditLog::factory()->create(['event' => 'amil.updated', 'trace_id' => $traceId]);
        AuditLog::factory()->create(['event' => 'amil.created']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs?filter[trace_id]='.$traceId, ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.event', 'amil.updated');
    }

    /** §25 D-15: tanggal filter = tanggal WITA (bukan tanggal UTC), sama dengan tab Aktivitas User. */
    public function test_date_filter_follows_wita_local_dates(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        AuditLog::factory()->create(['event' => 'wita.morning', 'created_at' => '2026-12-19 23:30:00']);    // 20 Des 07:30 WITA
        AuditLog::factory()->create(['event' => 'wita.late', 'created_at' => '2026-12-20 15:30:00']);       // 20 Des 23:30 WITA
        AuditLog::factory()->create(['event' => 'wita.next_day', 'created_at' => '2026-12-20 16:30:00']);   // 21 Des 00:30 WITA
        AuditLog::factory()->create(['event' => 'wita.day_before', 'created_at' => '2026-12-19 15:59:59']); // 19 Des 23:59 WITA

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs?filter[date_from]=2026-12-20&filter[date_to]=2026-12-20', ['Accept' => self::MEDIA_TYPE])
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['wita.morning', 'wita.late'],
            array_column(array_column($response->json('data'), 'attributes'), 'event'),
        );
    }

    /** §25 D-15: filter tidak valid ditolak 400 (sama dengan /user-activity-logs), bukan diabaikan. */
    #[DataProvider('invalidFilters')]
    public function test_invalid_filter_is_rejected_with_bad_request(string $query, string $parameter): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        AuditLog::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs?'.$query, ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(400)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('errors.0.status', '400')
            ->assertJsonPath('errors.0.code', 'invalid_query_parameter')
            ->assertJsonPath('errors.0.source.parameter', $parameter);
    }

    /** @return array<string, array{string, string}> */
    public static function invalidFilters(): array
    {
        return [
            'trace id not uuid' => ['filter[trace_id]=not-a-uuid', 'filter[trace_id]'],
            'date from wrong format' => ['filter[date_from]=22-12-2026', 'filter[date_from]'],
            'date to impossible' => ['filter[date_to]=2026-02-30', 'filter[date_to]'],
            'date to before date from' => ['filter[date_from]=2026-12-10&filter[date_to]=2026-12-01', 'filter[date_to]'],
            'actor id not numeric' => ['filter[actor_id]=abc', 'filter[actor_id]'],
            'subject user id zero' => ['filter[subject_user_id]=0', 'filter[subject_user_id]'],
            'organization unit id not numeric' => ['filter[organization_unit_id]=x1', 'filter[organization_unit_id]'],
            'event too long' => ['filter[event]='.str_repeat('a', 101), 'filter[event]'],
            'search too long' => ['filter[search]='.str_repeat('a', 101), 'filter[search]'],
            'filter not an object' => ['filter=abc', 'filter'],
            'page number not numeric' => ['page[number]=first', 'page[number]'],
        ];
    }

    public function test_user_without_permission_gets_forbidden_even_with_invalid_filter(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/v1/audit-logs?filter[trace_id]=not-a-uuid', ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_valid_filters_are_combined(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $actor = User::factory()->create();
        $traceId = '0d8a3b6e-7f21-4c55-9a0e-5b4c3d2e1f00';
        AuditLog::factory()->create(['event' => 'amil.updated', 'actor_id' => $actor->id, 'trace_id' => $traceId, 'created_at' => '2026-12-20 02:00:00']);
        AuditLog::factory()->create(['event' => 'amil.updated', 'actor_id' => $actor->id, 'created_at' => '2026-12-20 02:00:00']);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/audit-logs?filter[actor_id]={$actor->id}&filter[event]=amil.updated&filter[trace_id]={$traceId}&filter[date_from]=2026-12-20&filter[date_to]=2026-12-20&page[number]=1&page[size]=10", ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }
}
