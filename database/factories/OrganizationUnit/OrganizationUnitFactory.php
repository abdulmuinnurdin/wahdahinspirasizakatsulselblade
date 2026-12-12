<?php

namespace Database\Factories\OrganizationUnit;

use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini hanya membuat row `organization_units` mentah (tanpa closure row).
 * Untuk hierarki yang valid lengkap dengan closure table, gunakan
 * App\Http\Services\OrganizationUnitService::create(), bukan factory ini.
 *
 * @extends Factory<OrganizationUnit>
 */
class OrganizationUnitFactory extends Factory
{
    protected $model = OrganizationUnit::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'code' => fake()->unique()->lexify('OU-????'),
            'name' => fake()->unique()->company(),
            'country_id' => Country::factory(),
            'province_id' => null,
            'city_id' => null,
            'outlet_id' => null,
            'is_active' => true,
        ];
    }

    /** Unit root `global` (BR-ORG-12): tidak terikat geografi mana pun, tidak boleh punya parent. */
    public function global(): static
    {
        return $this->state(fn () => [
            'parent_id' => null,
            'unit_type' => OrganizationUnit::TYPE_GLOBAL,
            'country_id' => null,
        ]);
    }
}
