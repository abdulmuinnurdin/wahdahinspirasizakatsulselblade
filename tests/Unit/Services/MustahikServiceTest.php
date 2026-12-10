<?php

namespace Tests\Unit\Services;

use App\Http\Services\MustahikService;
use App\Http\Services\OrganizationUnitService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MustahikServiceTest extends TestCase
{
    use RefreshDatabase;

    private MustahikService $service;

    private OrganizationUnitService $organizationUnitService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(MustahikService::class);
        $this->organizationUnitService = app(OrganizationUnitService::class);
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

    private function baseAttributes(Country $country, Province $province, City $city, Outlet $outlet, array $overrides = []): array
    {
        return [
            'name' => 'Siti Aminah',
            'ktp_address' => 'Jl. Melati No. 2',
            'domicile_address' => 'Jl. Melati No. 2',
            'country_id' => $country->id,
            'province_id' => $province->id,
            'city_id' => $city->id,
            'district_name' => 'Kec. Contoh',
            'village_name' => 'Kel. Contoh',
            'domicile_status' => 'tetap',
            'outlet_id' => $outlet->id,
            'phone' => '081298765432',
            ...$overrides,
        ];
    }

    public function test_create_forces_status_active_and_generates_unique_code_regardless_of_input(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();

        $mustahik = $this->service->create($this->baseAttributes($country, $province, $city, $outlet, [
            'status' => Mustahik::STATUS_INACTIVE, // harus diabaikan, BR-MHK-03
        ]));

        $this->assertSame(Mustahik::STATUS_ACTIVE, $mustahik->status);
        $this->assertStringStartsWith('MHK-', $mustahik->mustahik_code);
        $this->assertDatabaseHas('audit_logs', ['event' => 'mustahik.created', 'auditable_id' => $mustahik->id]);
    }

    /** BR-MHK-07/FR-MHK-08: total_family_income = jumlah 4 kolom sumber, null diperlakukan 0. */
    public function test_create_computes_total_family_income_from_four_source_columns(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();

        $mustahik = $this->service->create($this->baseAttributes($country, $province, $city, $outlet, [
            'primary_income' => 1000000,
            'additional_income' => 250000,
            'spouse_income' => null,
            'family_member_income' => 50000,
        ]));

        $this->assertEquals(1300000.00, (float) $mustahik->total_family_income);
    }

    public function test_create_rejects_outlet_city_mismatch(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();
        $otherCity = City::factory()->create(['province_id' => $province->id]);

        $this->expectException(ValidationException::class);

        $this->service->create($this->baseAttributes($country, $province, $otherCity, $outlet));
    }

    /**
     * BR-MHK-07: rekalkulasi update() memakai nilai EXISTING untuk kolom sumber yang tidak
     * ikut dikirim di request, bukan menganggapnya 0.
     */
    public function test_update_recomputes_total_family_income_using_existing_values_for_omitted_columns(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();
        $mustahik = $this->service->create($this->baseAttributes($country, $province, $city, $outlet, [
            'primary_income' => 1000000,
            'additional_income' => 200000,
            'spouse_income' => 300000,
            'family_member_income' => 0,
        ]));

        // Hanya kirim primary_income yang berubah; 3 kolom sumber lain TIDAK dikirim.
        $updated = $this->service->update($mustahik, ['primary_income' => 1500000]);

        $this->assertEquals(2000000.00, (float) $updated->total_family_income); // 1.5jt + 200rb + 300rb + 0
    }

    public function test_update_ignores_status_code_and_total_family_income_overrides(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();
        $mustahik = $this->service->create($this->baseAttributes($country, $province, $city, $outlet, [
            'primary_income' => 1000000,
        ]));
        $originalCode = $mustahik->mustahik_code;

        $updated = $this->service->update($mustahik, [
            'status' => Mustahik::STATUS_INACTIVE,
            'mustahik_code' => 'HACK-000001',
            'total_family_income' => 999999999,
        ]);

        $this->assertSame(Mustahik::STATUS_ACTIVE, $updated->status);
        $this->assertSame($originalCode, $updated->mustahik_code);
        $this->assertEquals(1000000.00, (float) $updated->total_family_income);
    }

    public function test_transition_status_updates_status_and_logs_audit(): void
    {
        [$country, $province, $city, $outlet] = $this->createGeographyChain();
        $mustahik = $this->service->create($this->baseAttributes($country, $province, $city, $outlet));

        $updated = $this->service->transitionStatus($mustahik, Mustahik::STATUS_INACTIVE);

        $this->assertDatabaseHas('mustahiks', ['id' => $updated->id, 'status' => Mustahik::STATUS_INACTIVE]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'mustahik.status_changed', 'auditable_id' => $mustahik->id]);
    }

    /** BR-MHK-09: mustahik di luar scope akses user tidak boleh ikut ter-list. */
    public function test_list_only_returns_mustahiks_within_users_organization_unit_scope(): void
    {
        [$country, $province, $city, $outletInScope] = $this->createGeographyChain();
        $mustahikInScope = $this->service->create($this->baseAttributes($country, $province, $city, $outletInScope));
        $outletUnitInScope = $this->createOutletUnitFor($country, $province, $city, $outletInScope);

        [$otherCountry, $otherProvince, $otherCity, $outletOutOfScope] = $this->createGeographyChain();
        $mustahikOutOfScope = $this->service->create($this->baseAttributes($otherCountry, $otherProvince, $otherCity, $outletOutOfScope));
        $this->createOutletUnitFor($otherCountry, $otherProvince, $otherCity, $outletOutOfScope);

        $user = User::factory()->create();
        $localAccessLevel = AccessLevel::factory()->create(['code' => AccessLevel::LOCAL]);
        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $localAccessLevel->id,
            'organization_unit_id' => $outletUnitInScope->id,
            'is_active' => true,
        ]);

        $result = $this->service->list($user, [], 10, 1);

        $this->assertTrue($result->getCollection()->pluck('id')->contains($mustahikInScope->id));
        $this->assertFalse($result->getCollection()->pluck('id')->contains($mustahikOutOfScope->id));
    }
}
