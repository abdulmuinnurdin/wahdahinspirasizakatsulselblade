<?php

namespace Tests\Feature\Api\V1\Administration;

use App\Http\Services\OrganizationUnitService;
use App\Models\AuditLog\AuditLog;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Province\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * AC-ACT-16 (docs/prd/feature/09-audit-trail.md, BR-ACT-15/16): admin unit melihat log unitnya
 * dan turunannya lewat API langsung, tidak melihat log unit induk, unit sejajar, atau baris
 * tanpa unit. Scope ALL melihat semuanya.
 */
class AuditLogScopeTest extends TestCase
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

        foreach ($this->units as $name => $unit) {
            AuditLog::factory()->create(['organization_unit_id' => $unit->id, 'event' => "test.{$name}"]);
        }

        AuditLog::factory()->create(['organization_unit_id' => null, 'event' => 'test.no_unit']);
    }

    public function test_unit_admin_sees_logs_of_own_unit_and_descendants_only(): void
    {
        $response = $this->listAs($this->unitAdmin());

        $response->assertOk();
        $this->assertEqualsCanonicalizing(['test.own', 'test.child'], $this->events($response));
    }

    public function test_unit_admin_does_not_see_logs_without_unit(): void
    {
        $response = $this->listAs($this->unitAdmin(), '?filter[event]=test.no_unit');

        $response->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_filtering_by_a_unit_outside_scope_returns_nothing(): void
    {
        $admin = $this->unitAdmin();

        foreach (['parent', 'sibling'] as $name) {
            $this->listAs($admin, '?filter[organization_unit_id]='.$this->units[$name]->id)
                ->assertOk()
                ->assertJsonPath('meta.total', 0);
        }
    }

    public function test_filtering_by_a_descendant_unit_inside_scope_works(): void
    {
        $response = $this->listAs($this->unitAdmin(), '?filter[organization_unit_id]='.$this->units['child']->id);

        $response->assertOk();
        $this->assertSame(['test.child'], $this->events($response));
    }

    public function test_all_scope_sees_every_log_including_rows_without_unit(): void
    {
        $response = $this->listAs($this->userWithPermissions(['audit-log.view']));

        $response->assertOk()->assertJsonPath('meta.total', 5);
        $this->assertContains('test.no_unit', $this->events($response));
    }

    public function test_user_without_any_scope_sees_nothing(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'audit-log.view', 'guard_name' => 'web']));

        $this->listAs($user)->assertOk()->assertJsonPath('meta.total', 0);
    }

    private function unitAdmin(): User
    {
        return $this->userWithProvinceScope($this->units['own'], ['audit-log.view']);
    }

    private function listAs(User $user, string $query = ''): TestResponse
    {
        return $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs'.$query, ['Accept' => self::MEDIA_TYPE]);
    }

    /** @return list<string> */
    private function events(TestResponse $response): array
    {
        return array_column(array_column($response->json('data'), 'attributes'), 'event');
    }
}
