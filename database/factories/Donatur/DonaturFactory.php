<?php

namespace Database\Factories\Donatur;

use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\DonaturType\DonaturType;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Donatur>
 */
class DonaturFactory extends Factory
{
    protected $model = Donatur::class;

    public function definition(): array
    {
        // Hierarki Negara->Provinsi->Kota->Gerai dibangun SEKALI per baris di sini
        // (bukan 4 closure lepas per kolom) supaya selalu konsisten (BR-DNT-03-05).
        // Test yang butuh outlet spesifik pakai state forOutlet().
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        return [
            'donatur_code' => 'DNR-'.Str::padLeft((string) fake()->unique()->numberBetween(1, 999999), 6, '0'),
            'donatur_type_id' => DonaturType::factory(),
            'name' => fake()->name(),
            'address' => fake()->address(),
            'phone' => fake()->unique()->numerify('08##########'),
            'email' => fake()->unique()->safeEmail(),
            'status' => Donatur::STATUS_ACTIVE,
            'country_id' => $country->id,
            'province_id' => $province->id,
            'city_id' => $city->id,
            'outlet_id' => $outlet->id,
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
