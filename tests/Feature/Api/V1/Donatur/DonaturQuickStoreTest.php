<?php

namespace Tests\Feature\Api\V1\Donatur;

use App\Models\AuditLog\AuditLog;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** PRD 22 FR-PHM-06 / FR-PHM-11.4: Tambah Donatur cepat (POST /api/v1/donaturs/quick). */
class DonaturQuickStoreTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['donatur.view', 'donatur.create'];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function payload(array $overrides = []): array
    {
        return ['data' => ['type' => 'donaturs', 'attributes' => array_merge([
            'name' => 'Hamba Allah Cepat',
            'phone' => '081200000001',
            'donatur_type_id' => DonaturType::factory()->create()->id,
            'donatur_category_ids' => [DonaturCategory::factory()->create()->id],
        ], $overrides)]];
    }

    private function outletUnit(Outlet $outlet): OrganizationUnit
    {
        return OrganizationUnit::query()
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->where('outlet_id', $outlet->id)
            ->firstOrFail();
    }

    public function test_quick_create_with_chosen_outlet_derives_geography_and_leaves_address_empty(): void
    {
        $scope = $this->createProvinceWithOutlets();
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);
        $outlet = $scope['outlets'][1];
        $categoryId = DonaturCategory::factory()->create()->id;

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'organization_unit_id' => $scope['unit']->id,
            'outlet_id' => $outlet->id,
            'donatur_category_ids' => [$categoryId],
        ]), $this->headers());

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'donaturs')
            ->assertJsonPath('data.attributes.name', 'Hamba Allah Cepat')
            ->assertJsonPath('data.attributes.status', Donatur::STATUS_ACTIVE)
            ->assertJsonPath('data.attributes.address', null);

        $donatur = Donatur::query()->findOrFail($response->json('data.id'));
        $this->assertSame($outlet->id, $donatur->outlet_id);
        $this->assertSame($outlet->city_id, $donatur->city_id);
        $this->assertSame($scope['province']->id, $donatur->province_id);
        $this->assertSame($scope['province']->country_id, $donatur->country_id);
        $this->assertNotEmpty($donatur->donatur_code);
        $this->assertSame([$categoryId], $donatur->categories()->pluck('donatur_categories.id')->all());
        $this->assertTrue(AuditLog::query()->where('event', 'donatur.created')->where('auditable_id', $donatur->id)->exists());
    }

    public function test_outlet_is_taken_from_recording_unit_when_it_is_a_gerai(): void
    {
        $scope = $this->createProvinceWithOutlets();
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);
        $outlet = $scope['outlets'][0];

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'organization_unit_id' => $this->outletUnit($outlet)->id,
            'outlet_id' => $scope['outlets'][1]->id,
        ]), $this->headers());

        $response->assertStatus(201);
        $this->assertSame($outlet->id, Donatur::query()->findOrFail($response->json('data.id'))->outlet_id);
    }

    public function test_outlet_is_required_when_recording_unit_is_not_a_gerai(): void
    {
        $scope = $this->createProvinceWithOutlets();
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'organization_unit_id' => $scope['unit']->id,
        ]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/outlet_id');

        $this->assertSame(0, Donatur::query()->count());
    }

    /** BR-DNT-17 (reuse PRD 14): Kategori minimal satu. */
    public function test_at_least_one_category_is_required(): void
    {
        $scope = $this->createProvinceWithOutlets();
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'outlet_id' => $scope['outlets'][0]->id,
            'donatur_category_ids' => [],
        ]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_ids');
    }

    /** BR-DNT-01 (reuse after() StoreDonaturRequest): jenis nonaktif ditolak. */
    public function test_inactive_donatur_type_is_rejected(): void
    {
        $scope = $this->createProvinceWithOutlets();
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'outlet_id' => $scope['outlets'][0]->id,
            'donatur_type_id' => DonaturType::factory()->create(['is_active' => false])->id,
        ]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_type_id');
    }

    public function test_name_and_phone_are_required(): void
    {
        $scope = $this->createProvinceWithOutlets();
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'outlet_id' => $scope['outlets'][0]->id,
            'name' => null,
            'phone' => null,
        ]), $this->headers());

        $response->assertStatus(422);
        $pointers = collect($response->json('errors'))->pluck('source.pointer')->all();
        $this->assertContains('/data/attributes/name', $pointers);
        $this->assertContains('/data/attributes/phone', $pointers);
    }

    /** BR-DNT-13: outlet di luar scope user ditolak walau permission create ada. */
    public function test_outlet_outside_user_scope_is_forbidden(): void
    {
        $scope = $this->createProvinceWithOutlets(1);
        $otherScope = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'outlet_id' => $otherScope['outlets'][0]->id,
        ]), $this->headers())->assertStatus(403);

        $this->assertSame(0, Donatur::query()->count());
    }

    public function test_user_without_create_permission_is_forbidden(): void
    {
        $scope = $this->createProvinceWithOutlets(1);
        Permission::firstOrCreate(['name' => 'donatur.create', 'guard_name' => 'web']);
        $user = $this->userWithProvinceScope($scope['unit'], ['donatur.view']);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs/quick', $this->payload([
            'outlet_id' => $scope['outlets'][0]->id,
        ]), $this->headers())->assertStatus(403);
    }

    public function test_outlet_options_are_limited_to_scope_and_recording_unit(): void
    {
        $scope = $this->createProvinceWithOutlets(2);
        $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs/quick-outlet-options?filter[organization_unit_id]='.$scope['unit']->id, $this->headers());

        $response->assertOk()->assertJsonPath('meta.fixed', false);
        $ids = collect($response->json('data'))->pluck('id')->sort()->values()->all();
        $expected = collect($scope['outlets'])->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
        $this->assertSame($expected, $ids);
    }

    public function test_outlet_options_are_fixed_when_recording_unit_is_a_gerai(): void
    {
        $scope = $this->createProvinceWithOutlets(2);
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);
        $outlet = $scope['outlets'][1];

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs/quick-outlet-options?filter[organization_unit_id]='.$this->outletUnit($outlet)->id, $this->headers())
            ->assertOk()
            ->assertJsonPath('meta.fixed', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $outlet->id);
    }

    /** Regression PRD 14: form Add Donatur lengkap tetap mewajibkan alamat. */
    public function test_full_store_still_requires_address(): void
    {
        $scope = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($scope['unit'], self::PERMISSIONS);
        $outlet = $scope['outlets'][0];

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/donaturs', $this->payload([
            'outlet_id' => $outlet->id,
            'city_id' => $outlet->city_id,
            'province_id' => $scope['province']->id,
            'country_id' => $scope['province']->country_id,
        ]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/address');
    }
}
