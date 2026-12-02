<?php

namespace Tests\Unit\Services;

use App\Http\Services\OrganizationUnitAccessService;
use App\Http\Services\OrganizationUnitService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationUnitAccessServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrganizationUnitAccessService $service;

    private OrganizationUnitService $organizationUnitService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new OrganizationUnitAccessService();
        $this->organizationUnitService = app(OrganizationUnitService::class);
    }

    public function test_user_without_any_access_returns_empty_collection(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($this->service->accessibleUnitIds($user)->isEmpty());
    }

    public function test_all_access_level_returns_every_organization_unit(): void
    {
        [$countryUnit, $provinceUnit, $cityUnit, $outletUnit] = $this->createFullChain();
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->accessLevel(AccessLevel::ALL)->id,
            'organization_unit_id' => null,
        ]);

        $accessible = $this->service->accessibleUnitIds($user);

        $this->assertTrue($accessible->contains($countryUnit->id));
        $this->assertTrue($accessible->contains($provinceUnit->id));
        $this->assertTrue($accessible->contains($cityUnit->id));
        $this->assertTrue($accessible->contains($outletUnit->id));
    }

    public function test_province_access_level_returns_province_and_descendants_only(): void
    {
        [$countryUnit, $provinceUnit, $cityUnit, $outletUnit] = $this->createFullChain();
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->accessLevel(AccessLevel::PROVINCE)->id,
            'organization_unit_id' => $provinceUnit->id,
        ]);

        $accessible = $this->service->accessibleUnitIds($user);

        $this->assertFalse($accessible->contains($countryUnit->id));
        $this->assertTrue($accessible->contains($provinceUnit->id));
        $this->assertTrue($accessible->contains($cityUnit->id));
        $this->assertTrue($accessible->contains($outletUnit->id));
    }

    public function test_local_access_level_on_outlet_returns_only_that_outlet(): void
    {
        [, , $cityUnit, $outletUnit] = $this->createFullChain();
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->accessLevel(AccessLevel::LOCAL)->id,
            'organization_unit_id' => $outletUnit->id,
        ]);

        $accessible = $this->service->accessibleUnitIds($user);

        $this->assertFalse($accessible->contains($cityUnit->id));
        $this->assertTrue($accessible->contains($outletUnit->id));
        $this->assertCount(1, $accessible);
    }

    public function test_inactive_access_is_excluded(): void
    {
        [, , , $outletUnit] = $this->createFullChain();
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->accessLevel(AccessLevel::LOCAL)->id,
            'organization_unit_id' => $outletUnit->id,
            'is_active' => false,
        ]);

        $this->assertTrue($this->service->accessibleUnitIds($user)->isEmpty());
    }

    public function test_expired_access_is_excluded(): void
    {
        [, , , $outletUnit] = $this->createFullChain();
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->accessLevel(AccessLevel::LOCAL)->id,
            'organization_unit_id' => $outletUnit->id,
            'ends_at' => now()->subDay(),
        ]);

        $this->assertTrue($this->service->accessibleUnitIds($user)->isEmpty());
    }

    public function test_not_yet_started_access_is_excluded(): void
    {
        [, , , $outletUnit] = $this->createFullChain();
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->accessLevel(AccessLevel::LOCAL)->id,
            'organization_unit_id' => $outletUnit->id,
            'starts_at' => now()->addDay(),
        ]);

        $this->assertTrue($this->service->accessibleUnitIds($user)->isEmpty());
    }

    public function test_can_access_unit_reflects_accessible_unit_ids(): void
    {
        [$countryUnit, , , $outletUnit] = $this->createFullChain();
        $user = User::factory()->create();

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => $this->accessLevel(AccessLevel::LOCAL)->id,
            'organization_unit_id' => $outletUnit->id,
        ]);

        $this->assertTrue($this->service->canAccessUnit($user, $outletUnit->id));
        $this->assertFalse($this->service->canAccessUnit($user, $countryUnit->id));
    }

    private function accessLevel(string $code): AccessLevel
    {
        return AccessLevel::query()->firstOrCreate(['code' => $code], ['name' => $code]);
    }

    /** @return array{0: OrganizationUnit, 1: OrganizationUnit, 2: OrganizationUnit, 3: OrganizationUnit} */
    private function createFullChain(): array
    {
        $country = Country::factory()->create();
        $countryUnit = $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'country_id' => $country->id,
        ]);

        $province = Province::factory()->create(['country_id' => $country->id]);
        $provinceUnit = $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Sulawesi Selatan',
            'parent_id' => $countryUnit->id,
            'province_id' => $province->id,
        ]);

        $city = City::factory()->create(['province_id' => $province->id]);
        $cityUnit = $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_CITY,
            'name' => 'Makassar',
            'parent_id' => $provinceUnit->id,
            'city_id' => $city->id,
        ]);

        $outlet = Outlet::factory()->create(['city_id' => $city->id]);
        $outletUnit = $this->organizationUnitService->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'name' => 'Outlet Makassar 01',
            'parent_id' => $cityUnit->id,
            'outlet_id' => $outlet->id,
        ]);

        return [$countryUnit, $provinceUnit, $cityUnit, $outletUnit];
    }
}
