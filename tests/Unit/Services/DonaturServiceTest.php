<?php

namespace Tests\Unit\Services;

use App\Http\Services\DonaturService;
use App\Http\Services\OrganizationUnitService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\DonaturType\DonaturType;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DonaturServiceTest extends TestCase
{
    use RefreshDatabase;

    private DonaturService $service;

    private OrganizationUnitService $organizationUnitService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(DonaturService::class);
        $this->organizationUnitService = app(OrganizationUnitService::class);
    }

    /** Bangun chain unit country->province->city->outlet lewat OrganizationUnitService (closure table valid), untuk $outlet yang sama dengan yang dipakai Donatur. */
    private function createOutletUnitFor(Country $country, Province $province, City $city, Outlet $outlet): OrganizationUnit
    {
        $countryUnit = $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Negara '.$country->id,
            'country_id' => $country->id,
        ]);
        $provinceUnit = $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi '.$province->id,
            'parent_id' => $countryUnit->id,
            'province_id' => $province->id,
        ]);
        $cityUnit = $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_CITY,
            'name' => 'Kota '.$city->id,
            'parent_id' => $provinceUnit->id,
            'city_id' => $city->id,
        ]);

        return $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'name' => 'Outlet '.$outlet->id,
            'parent_id' => $cityUnit->id,
            'outlet_id' => $outlet->id,
        ]);
    }

    /** @return array{0: Country, 1: Province, 2: City, 3: Outlet} */
    private function createGeographyChain(): array
    {
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        return [$country, $province, $city, $outlet];
    }

    private function baseAttributes(Country $country, Province $province, City $city, Outlet $outlet): array
    {
        return [
            'donatur_type_id' => DonaturType::factory()->create()->id,
            'name' => 'Budi Santoso',
            'address' => 'Jl. Merdeka No. 1',
            'phone' => '081234567890',
            'email' => 'budi@example.test',
            'country_id' => $country->id,
            'province_id' => $province->id,
            'city_id' => $city->id,
            'outlet_id' => $outlet->id,
        ];
    }

    public function test_create_forces_status_active_and_generates_unique_code_regardless_of_input(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();

        $donatur = $this->service->create([
            ...$this->baseAttributes($country, $province, $city, $outlet),
            'status' => Donatur::STATUS_BLOCKED, // harus diabaikan, BR-DNT-08
        ]);

        $this->assertSame(Donatur::STATUS_ACTIVE, $donatur->status);
        $this->assertStringStartsWith('DNR-', $donatur->donatur_code);
        $this->assertDatabaseHas('donaturs', ['id' => $donatur->id, 'status' => Donatur::STATUS_ACTIVE]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'donatur.created', 'auditable_id' => $donatur->id]);
    }

    public function test_create_rejects_outlet_city_mismatch(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();
        $otherCity = City::factory()->create(['province_id' => $province->id]);

        $this->expectException(ValidationException::class);

        $this->service->create([
            ...$this->baseAttributes($country, $province, $city, $outlet),
            'city_id' => $otherCity->id, // tidak cocok dengan outlet->city_id (BR-DNT-03-05)
        ]);
    }

    public function test_update_ignores_status_and_code_but_logs_audit_for_changed_fields_only(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();
        $donatur = $this->service->create($this->baseAttributes($country, $province, $city, $outlet));
        $originalCode = $donatur->donatur_code;

        $updated = $this->service->update($donatur, [
            'name' => 'Budi Santoso Updated',
            'status' => Donatur::STATUS_BLOCKED,
            'donatur_code' => 'HACK-000001',
        ]);

        $this->assertSame('Budi Santoso Updated', $updated->name);
        $this->assertSame(Donatur::STATUS_ACTIVE, $updated->status);
        $this->assertSame($originalCode, $updated->donatur_code);
        $this->assertDatabaseHas('audit_logs', ['event' => 'donatur.updated', 'auditable_id' => $donatur->id]);
    }

    public function test_transition_status_updates_status_and_logs_audit(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();
        $donatur = $this->service->create($this->baseAttributes($country, $province, $city, $outlet));

        $updated = $this->service->transitionStatus($donatur, Donatur::STATUS_BLOCKED);

        $this->assertDatabaseHas('donaturs', ['id' => $updated->id, 'status' => Donatur::STATUS_BLOCKED]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'donatur.status_changed', 'auditable_id' => $donatur->id]);
    }

    /** BR-DNT-13: donatur di luar scope akses user (outlet lain, closure berbeda) tidak boleh ikut ter-list. */
    public function test_list_only_returns_donaturs_within_users_organization_unit_scope(): void
    {
        [$country, $province, $city, $outletInScope] = $this->createGeographyChain();
        $donaturInScope = $this->service->create($this->baseAttributes($country, $province, $city, $outletInScope));
        $outletUnitInScope = $this->createOutletUnitFor($country, $province, $city, $outletInScope);

        [$otherCountry, $otherProvince, $otherCity, $outletOutOfScope] = $this->createGeographyChain();
        $donaturOutOfScope = $this->service->create($this->baseAttributes($otherCountry, $otherProvince, $otherCity, $outletOutOfScope));
        $this->createOutletUnitFor($otherCountry, $otherProvince, $otherCity, $outletOutOfScope);

        $user = User::factory()->create();
        $localAccessLevel = AccessLevel::factory()->create(['code' => AccessLevel::LOCAL]);
        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $localAccessLevel->id,
            'organization_unit_id' => $outletUnitInScope->id,
            'is_active' => true,
        ]);

        $accessibleOutletIds = $this->service->accessibleOutletIds($user);
        $result = $this->service->list($user, [], 10, 1);

        $this->assertTrue($accessibleOutletIds->contains($outletInScope->id));
        $this->assertFalse($accessibleOutletIds->contains($outletOutOfScope->id));
        $this->assertTrue($result->getCollection()->pluck('id')->contains($donaturInScope->id));
        $this->assertFalse($result->getCollection()->pluck('id')->contains($donaturOutOfScope->id));
    }

    public function test_accessible_outlet_ids_is_empty_for_user_without_any_access(): void
    {
        $user = User::factory()->create();

        $accessibleOutletIds = $this->service->accessibleOutletIds($user);

        $this->assertTrue($accessibleOutletIds->isEmpty());
    }
}
