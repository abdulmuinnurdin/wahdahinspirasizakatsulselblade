<?php

namespace Tests\Unit\Services;

use App\Http\Services\OrganizationUnitService;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrganizationUnitServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrganizationUnitService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(OrganizationUnitService::class);
    }

    public function test_create_root_country_unit_without_parent(): void
    {
        $country = Country::factory()->create();

        $unit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'country_id' => $country->id,
        ]);

        $this->assertDatabaseHas('organization_units', ['id' => $unit->id, 'parent_id' => null]);
        $this->assertDatabaseHas('organization_unit_closures', [
            'ancestor_id' => $unit->id,
            'descendant_id' => $unit->id,
            'depth' => 0,
        ]);
    }

    public function test_create_global_root_unit_without_parent(): void
    {
        $unit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_GLOBAL,
            'name' => 'WIZ Pusat',
        ]);

        $this->assertDatabaseHas('organization_units', ['id' => $unit->id, 'parent_id' => null, 'unit_type' => OrganizationUnit::TYPE_GLOBAL]);
        $this->assertDatabaseHas('organization_unit_closures', [
            'ancestor_id' => $unit->id,
            'descendant_id' => $unit->id,
            'depth' => 0,
        ]);
    }

    public function test_create_global_unit_with_parent_is_rejected(): void
    {
        $globalUnit = $this->createGlobalUnit('WIZ Pusat');

        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_GLOBAL,
            'name' => 'WIZ Pusat Lain',
            'parent_id' => $globalUnit->id,
        ]);
    }

    public function test_create_global_unit_with_geography_column_is_rejected(): void
    {
        $country = Country::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_GLOBAL,
            'name' => 'WIZ Pusat',
            'country_id' => $country->id,
        ]);
    }

    public function test_create_country_under_global_succeeds(): void
    {
        $globalUnit = $this->createGlobalUnit('WIZ Pusat');
        $country = Country::factory()->create();

        $countryUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'WIZ Indonesia',
            'parent_id' => $globalUnit->id,
            'country_id' => $country->id,
        ]);

        $this->assertDatabaseHas('organization_units', ['id' => $countryUnit->id, 'parent_id' => $globalUnit->id]);
        $this->assertDatabaseHas('organization_unit_closures', [
            'ancestor_id' => $globalUnit->id,
            'descendant_id' => $countryUnit->id,
            'depth' => 1,
        ]);
    }

    public function test_create_country_with_non_global_parent_is_rejected(): void
    {
        $countryUnit = $this->createCountryUnit();
        $province = Province::factory()->create(['country_id' => $countryUnit->country_id]);
        $provinceUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'parent_id' => $countryUnit->id,
            'province_id' => $province->id,
        ]);
        $otherCountry = Country::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'WIZ Arab Saudi',
            'parent_id' => $provinceUnit->id,
            'country_id' => $otherCountry->id,
        ]);
    }

    public function test_ancestor_ids_with_self_returns_unit_and_all_ancestors(): void
    {
        $countryUnit = $this->createCountryUnit();
        $provinceUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);
        $siblingProvince = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Barat',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);

        $ids = $this->service->ancestorIdsWithSelf($provinceUnit->id);

        $this->assertEqualsCanonicalizing([$countryUnit->id, $provinceUnit->id], $ids->all());
        $this->assertNotContains($siblingProvince->id, $ids->all());
    }

    public function test_descendant_ids_with_self_returns_unit_and_all_descendants(): void
    {
        $countryUnit = $this->createCountryUnit();
        $provinceUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);
        $siblingProvince = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Barat',
            'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create()->id,
        ]);

        $this->assertEqualsCanonicalizing(
            [$countryUnit->id, $provinceUnit->id, $siblingProvince->id],
            $this->service->descendantIdsWithSelf($countryUnit->id)->all()
        );
        $this->assertSame([$provinceUnit->id], $this->service->descendantIdsWithSelf($provinceUnit->id)->all());
    }

    public function test_create_province_under_country_succeeds(): void
    {
        $countryUnit = $this->createCountryUnit();
        $province = Province::factory()->create();

        $provinceUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'parent_id' => $countryUnit->id,
            'province_id' => $province->id,
        ]);

        $this->assertDatabaseHas('organization_units', ['id' => $provinceUnit->id, 'parent_id' => $countryUnit->id]);
        $this->assertDatabaseHas('organization_unit_closures', [
            'ancestor_id' => $countryUnit->id,
            'descendant_id' => $provinceUnit->id,
            'depth' => 1,
        ]);
    }

    public function test_create_province_without_parent_is_rejected(): void
    {
        $province = Province::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'province_id' => $province->id,
        ]);
    }

    public function test_create_outlet_with_city_skipped_is_rejected(): void
    {
        $countryUnit = $this->createCountryUnit();
        $outlet = Outlet::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'name' => 'Outlet Makassar 01',
            'parent_id' => $countryUnit->id,
            'outlet_id' => $outlet->id,
        ]);
    }

    public function test_create_unit_without_matching_geography_column_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
        ]);
    }

    public function test_create_unit_with_duplicate_name_is_rejected_regardless_of_geography(): void
    {
        $this->createCountryUnit('Indonesia');
        $otherCountry = Country::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'country_id' => $otherCountry->id,
        ]);
    }

    public function test_create_unit_with_duplicate_code_is_rejected_regardless_of_geography(): void
    {
        $country = Country::factory()->create();

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'code' => 'ID-01',
            'country_id' => $country->id,
        ]);

        $otherCountry = Country::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia Raya',
            'code' => 'ID-01',
            'country_id' => $otherCountry->id,
        ]);
    }

    public function test_create_unit_with_different_name_and_code_is_allowed(): void
    {
        $this->createCountryUnit('Indonesia');
        $otherCountry = Country::factory()->create();

        $secondUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia Raya',
            'country_id' => $otherCountry->id,
        ]);

        $this->assertDatabaseHas('organization_units', ['id' => $secondUnit->id, 'name' => 'Indonesia Raya']);
    }

    public function test_update_name_to_match_another_units_name_is_rejected(): void
    {
        $this->createCountryUnit('Indonesia');
        $otherUnit = $this->createCountryUnit('Indonesia Raya');

        $this->expectException(ValidationException::class);

        $this->service->update($otherUnit, ['name' => 'Indonesia']);
    }

    public function test_update_code_to_match_another_units_code_is_rejected(): void
    {
        $country = Country::factory()->create();
        $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'code' => 'ID-01',
            'country_id' => $country->id,
        ]);

        $otherUnit = $this->createCountryUnit('Indonesia Raya');

        $this->expectException(ValidationException::class);

        $this->service->update($otherUnit, ['code' => 'ID-01']);
    }

    public function test_update_without_changing_name_or_code_is_not_treated_as_duplicate_of_itself(): void
    {
        $countryUnit = $this->createCountryUnit();

        $updated = $this->service->update($countryUnit, ['is_active' => false]);

        $this->assertDatabaseHas('organization_units', ['id' => $updated->id, 'is_active' => false]);
    }

    public function test_update_parent_to_own_descendant_is_rejected_as_circular(): void
    {
        [$countryUnit, $provinceUnit, $cityUnit] = $this->createFullChain();

        $this->expectException(ValidationException::class);

        $this->service->update($countryUnit, ['parent_id' => $cityUnit->id]);
    }

    public function test_update_parent_to_self_is_rejected(): void
    {
        $countryUnit = $this->createCountryUnit();

        $this->expectException(ValidationException::class);

        $this->service->update($countryUnit, ['parent_id' => $countryUnit->id]);
    }

    public function test_ancestors_of_outlet_returns_city_province_country_in_order(): void
    {
        [$countryUnit, $provinceUnit, $cityUnit, $outletUnit] = $this->createFullChain();

        $ancestors = $this->service->ancestorsOf($outletUnit);

        $this->assertSame(
            [$cityUnit->id, $provinceUnit->id, $countryUnit->id],
            $ancestors->pluck('id')->all(),
        );
    }

    public function test_descendants_of_province_returns_city_and_outlet(): void
    {
        [$countryUnit, $provinceUnit, $cityUnit, $outletUnit] = $this->createFullChain();

        $descendants = $this->service->descendantsOf($provinceUnit);

        $this->assertSame(
            [$cityUnit->id, $outletUnit->id],
            $descendants->pluck('id')->all(),
        );
    }

    public function test_moving_city_to_another_province_rebuilds_closure_for_its_outlet(): void
    {
        [$countryUnit, $provinceUnit, $cityUnit, $outletUnit] = $this->createFullChain();

        $otherCountryUnit = $this->createCountryUnit('Negara Lain');
        $otherProvince = Province::factory()->create(['country_id' => $otherCountryUnit->country_id]);
        $otherProvinceUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi Lain',
            'parent_id' => $otherCountryUnit->id,
            'province_id' => $otherProvince->id,
        ]);

        $this->service->update($cityUnit, ['parent_id' => $otherProvinceUnit->id]);

        $this->assertDatabaseHas('organization_unit_closures', [
            'ancestor_id' => $otherProvinceUnit->id,
            'descendant_id' => $outletUnit->id,
            'depth' => 2,
        ]);
        $this->assertDatabaseMissing('organization_unit_closures', [
            'ancestor_id' => $provinceUnit->id,
            'descendant_id' => $outletUnit->id,
        ]);
        $this->assertDatabaseMissing('organization_unit_closures', [
            'ancestor_id' => $countryUnit->id,
            'descendant_id' => $outletUnit->id,
        ]);
    }

    public function test_deactivate_and_activate_toggle_is_active(): void
    {
        $countryUnit = $this->createCountryUnit();

        $this->service->deactivate($countryUnit);
        $this->assertDatabaseHas('organization_units', ['id' => $countryUnit->id, 'is_active' => false]);

        $this->service->activate($countryUnit);
        $this->assertDatabaseHas('organization_units', ['id' => $countryUnit->id, 'is_active' => true]);
    }

    private function createGlobalUnit(string $name = 'WIZ Pusat'): OrganizationUnit
    {
        return $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_GLOBAL,
            'name' => $name,
        ]);
    }

    private function createCountryUnit(string $name = 'Indonesia'): OrganizationUnit
    {
        $country = Country::factory()->create();

        return $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => $name,
            'country_id' => $country->id,
        ]);
    }

    /** @return array{0: OrganizationUnit, 1: OrganizationUnit, 2: OrganizationUnit, 3: OrganizationUnit} */
    private function createFullChain(): array
    {
        $countryUnit = $this->createCountryUnit();

        $province = Province::factory()->create(['country_id' => $countryUnit->country_id]);
        $provinceUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'parent_id' => $countryUnit->id,
            'province_id' => $province->id,
        ]);

        $city = City::factory()->create(['province_id' => $province->id]);
        $cityUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_CITY,
            'name' => 'Makassar',
            'parent_id' => $provinceUnit->id,
            'city_id' => $city->id,
        ]);

        $outlet = Outlet::factory()->create(['city_id' => $city->id]);
        $outletUnit = $this->service->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'name' => 'Outlet Makassar 01',
            'parent_id' => $cityUnit->id,
            'outlet_id' => $outlet->id,
        ]);

        return [$countryUnit, $provinceUnit, $cityUnit, $outletUnit];
    }
}
