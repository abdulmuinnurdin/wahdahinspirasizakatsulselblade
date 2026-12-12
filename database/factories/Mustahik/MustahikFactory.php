<?php

namespace Database\Factories\Mustahik;

use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Mustahik\Mustahik;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Mustahik>
 */
class MustahikFactory extends Factory
{
    protected $model = Mustahik::class;

    public function definition(): array
    {
        // Hierarki Negara->Provinsi->Kota->Gerai dibangun SEKALI per baris (BR-MHK-01),
        // test yang butuh outlet spesifik pakai state forOutlet().
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        return [
            'mustahik_code' => 'MHK-'.Str::padLeft((string) fake()->unique()->numberBetween(1, 999999), 6, '0'),
            'name' => fake()->name(),
            'ktp_address' => fake()->address(),
            'domicile_address' => fake()->streetAddress(),
            'country_id' => $country->id,
            'province_id' => $province->id,
            'city_id' => $city->id,
            'district_name' => fake()->citySuffix(),
            'village_name' => fake()->citySuffix(),
            'domicile_status' => 'tetap',
            'outlet_id' => $outlet->id,
            'phone' => fake()->unique()->numerify('08##########'),
            'status' => Mustahik::STATUS_ACTIVE,
        ];
    }

    /** Pakai outlet (dan hierarki wilayahnya) yang sudah ada, bukan membuat baru. */
    public function forOutlet(Outlet $outlet): static
    {
        $city = $outlet->city;

        return $this->state([
            'outlet_id' => $outlet->id,
            'city_id' => $city->id,
            'province_id' => $city->province_id,
            'country_id' => $city->province->country_id,
        ]);
    }
}
