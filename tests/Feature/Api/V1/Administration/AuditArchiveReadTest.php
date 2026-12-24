<?php

namespace Tests\Feature\Api\V1\Administration;

use App\Http\Services\OrganizationUnitService;
use App\Models\AuditLog\AuditLog;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * FR-ACT-08/09 (docs/prd/feature/09-audit-trail.md): pilihan Arsip (`filter[source]=archive`) di
 * API Audit membaca tabel `_completed` dengan scope unit (BR-ACT-15/16) dan penyembunyian
 * data sensitif (BR-ACT-09) yang sama dengan tabel aktif.
 */
class AuditArchiveReadTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    /** @var array<string, OrganizationUnit> */
    private array $units;

    protected function setUp(): void
    {
        parent::setUp();

        $service = app(OrganizationUnitService::class);
        $country = Country::factory()->create();

        $countryUnit = $service->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'name' => 'Negara', 'country_id' => $country->id]);
        $provinceUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE, 'name' => 'Provinsi A', 'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create(['country_id' => $country->id])->id,
        ]);
        $siblingUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE, 'name' => 'Provinsi B', 'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create(['country_id' => $country->id])->id,
        ]);
        $childUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_CITY, 'name' => 'Kota A', 'parent_id' => $provinceUnit->id,
            'city_id' => City::factory()->create(['province_id' => $provinceUnit->province_id])->id,
        ]);

        // Buang log organization.created dari pembuatan unit di atas: test ini memakai baris buatannya sendiri.
        AuditLog::query()->delete();

        $this->units = ['parent' => $countryUnit, 'own' => $provinceUnit, 'sibling' => $siblingUnit, 'child' => $childUnit];
        $old = Carbon::now()->subDays(400);

        foreach ($this->units as $name => $unit) {
            AuditLog::factory()->create([
                'organization_unit_id' => $unit->id, 'event' => "archived.{$name}", 'created_at' => $old,
                'old_values' => ['name' => 'Lama', 'nik' => '7371000000000001'],
                'new_values' => ['name' => 'Baru', 'nik' => '7371000000000002'],
            ]);
            UserActivityLog::factory()->create(['organization_unit_id' => $unit->id, 'activity' => "archived.{$name}", 'created_at' => $old]);
        }

        AuditLog::factory()->create(['organization_unit_id' => null, 'event' => 'archived.no_unit', 'created_at' => $old]);
        UserActivityLog::factory()->failedLogin()->create(['organization_unit_id' => null, 'activity' => 'archived.no_unit', 'created_at' => $old]);

        $this->artisan('audit:archive')->assertSuccessful();

        AuditLog::factory()->create(['organization_unit_id' => $provinceUnit->id, 'event' => 'live.own']);
        UserActivityLog::factory()->create(['organization_unit_id' => $provinceUnit->id, 'activity' => 'live.own']);
    }

    public function test_archive_audit_logs_respect_unit_scope_and_exclude_live_rows(): void
    {
        $response = $this->getAs($this->unitAdmin(), '/api/v1/audit-logs?filter[source]=archive');

        $response->assertOk()->assertJsonPath('data.0.type', 'audit-logs');
        $this->assertEqualsCanonicalizing(['archived.own', 'archived.child'], $this->column($response, 'event'));
    }

    public function test_archive_audit_logs_hide_sensitive_values(): void
    {
        $response = $this->getAs($this->unitAdmin(), '/api/v1/audit-logs?filter[source]=archive&filter[event]=archived.own');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.old_values', ['name' => 'Lama'])
            ->assertJsonPath('data.0.attributes.new_values', ['name' => 'Baru'])
            ->assertJsonCount(1, 'data.0.attributes.sensitive_changes');
        $this->assertStringNotContainsString('7371000000000001', $response->getContent());
    }

    public function test_all_scope_sees_every_archived_audit_log_and_default_source_stays_live(): void
    {
        $viewer = $this->userWithPermissions(['audit-log.view']);

        $this->getAs($viewer, '/api/v1/audit-logs?filter[source]=archive')->assertOk()->assertJsonPath('meta.total', 5);
        $this->assertSame(['live.own'], $this->column($this->getAs($viewer, '/api/v1/audit-logs'), 'event'));
    }

    public function test_archive_activities_respect_unit_scope_without_default_date_range(): void
    {
        $response = $this->getAs($this->unitAdmin(), '/api/v1/user-activity-logs?filter[source]=archive');

        $response->assertOk()->assertJsonPath('data.0.type', 'user-activity-logs')->assertJsonMissingPath('data.0.attributes.email_hash');
        $this->assertEqualsCanonicalizing(['archived.own', 'archived.child'], $this->column($response, 'activity'));
    }

    public function test_activities_default_source_stays_live(): void
    {
        $response = $this->getAs($this->userWithPermissions(['audit-log.view']), '/api/v1/user-activity-logs');

        $this->assertSame(['live.own'], $this->column($response->assertOk(), 'activity'));
    }

    public function test_unknown_activity_source_is_rejected(): void
    {
        $this->getAs($this->unitAdmin(), '/api/v1/user-activity-logs?filter[source]=other')
            ->assertStatus(400)
            ->assertJsonPath('errors.0.source.parameter', 'filter[source]');
    }

    public function test_unknown_audit_log_source_is_rejected_instead_of_reading_live_rows(): void
    {
        $this->getAs($this->unitAdmin(), '/api/v1/audit-logs?filter[source]=other')
            ->assertStatus(400)
            ->assertJsonPath('errors.0.status', '400')
            ->assertJsonPath('errors.0.code', 'invalid_query_parameter')
            ->assertJsonPath('errors.0.source.parameter', 'filter[source]');
    }

    public function test_explicit_live_audit_log_source_reads_live_rows(): void
    {
        $response = $this->getAs($this->unitAdmin(), '/api/v1/audit-logs?filter[source]=live');

        $this->assertSame(['live.own'], $this->column($response->assertOk(), 'event'));
    }

    public function test_user_without_permission_gets_forbidden_even_with_unknown_source(): void
    {
        $this->getAs(User::factory()->create(), '/api/v1/audit-logs?filter[source]=other')->assertForbidden();
    }

    private function unitAdmin(): User
    {
        return $this->userWithProvinceScope($this->units['own'], ['audit-log.view']);
    }

    private function getAs(User $user, string $uri): TestResponse
    {
        return $this->actingAs($user, 'sanctum')->getJson($uri, ['Accept' => self::MEDIA_TYPE]);
    }

    /** @return list<mixed> */
    private function column(TestResponse $response, string $attribute): array
    {
        return array_column(array_column($response->json('data'), 'attributes'), $attribute);
    }
}
