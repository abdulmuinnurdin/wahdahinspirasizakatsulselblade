<?php

namespace Tests\Concerns;

use App\Http\Services\OrganizationUnitService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Spatie\Permission\Models\Permission;

/**
 * Helper test scoping wilayah (BR-DNT-13 / BR-MHK-09): membangun hierarki geografi
 * Negara -> Provinsi -> Kota -> Gerai SEKALIGUS Organization Unit + closure table-nya
 * (lewat OrganizationUnitService::create(), bukan factory mentah, supaya closure
 * ancestor/descendant terbentuk), lalu memberi user scope PROVINCE ke unit provinsi.
 */
trait BuildsRegionalScope
{
    /**
     * Satu Provinsi dengan $cityCount Kota, masing-masing 1 Gerai.
     *
     * @return array{province: Province, unit: OrganizationUnit, outlets: array<int, Outlet>}
     */
    protected function createProvinceWithOutlets(int $cityCount = 2): array
    {
        $service = app(OrganizationUnitService::class);

        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);

        $countryUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Negara '.$country->id,
            'country_id' => $country->id,
        ]);
        $provinceUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE,
            'name' => 'Provinsi '.$province->id,
            'parent_id' => $countryUnit->id,
            'province_id' => $province->id,
        ]);

        $outlets = [];

        for ($i = 0; $i < $cityCount; $i++) {
            $city = City::factory()->create(['province_id' => $province->id]);
            $outlet = Outlet::factory()->create(['city_id' => $city->id]);

            $cityUnit = $service->create([
                'unit_type' => OrganizationUnit::TYPE_CITY,
                'name' => 'Kota '.$city->id,
                'parent_id' => $provinceUnit->id,
                'city_id' => $city->id,
            ]);
            $service->create([
                'unit_type' => OrganizationUnit::TYPE_OUTLET,
                'name' => 'Gerai '.$outlet->id,
                'parent_id' => $cityUnit->id,
                'outlet_id' => $outlet->id,
            ]);

            $outlets[] = $outlet;
        }

        return ['province' => $province, 'unit' => $provinceUnit, 'outlets' => $outlets];
    }

    /** User dengan permission global + access scope PROVINCE ke $provinceUnit (bukan ALL). */
    protected function userWithProvinceScope(OrganizationUnit $provinceUnit, array $permissions): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $user->givePermissionTo($permissions);

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(
                ['code' => AccessLevel::PROVINCE],
                ['name' => AccessLevel::PROVINCE],
            )->id,
            'organization_unit_id' => $provinceUnit->id,
            'is_active' => true,
        ]);

        return $user;
    }
}
