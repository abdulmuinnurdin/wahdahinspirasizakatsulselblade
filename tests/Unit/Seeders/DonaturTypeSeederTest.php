<?php

namespace Tests\Unit\Seeders;

use App\Models\DonaturType\DonaturType;
use Database\Seeders\DonaturTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonaturTypeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_individual_institution_mosque_and_shop_types(): void
    {
        $this->seed(DonaturTypeSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['Individu', 'Institusi', 'Masjid', 'Toko/Warung'],
            DonaturType::query()->pluck('name')->all()
        );
        $this->assertSame(4, DonaturType::query()->where('is_active', true)->count());
    }

    public function test_running_twice_does_not_duplicate_types(): void
    {
        $this->seed(DonaturTypeSeeder::class);
        $this->seed(DonaturTypeSeeder::class);

        $this->assertDatabaseCount('donatur_types', 4);
    }

    public function test_keeps_existing_type_status_untouched(): void
    {
        DonaturType::factory()->create(['name' => 'Masjid', 'is_active' => false]);

        $this->seed(DonaturTypeSeeder::class);

        $this->assertDatabaseCount('donatur_types', 4);
        $this->assertDatabaseHas('donatur_types', ['name' => 'Masjid', 'is_active' => false]);
    }
}
