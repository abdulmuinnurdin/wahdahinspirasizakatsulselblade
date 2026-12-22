<?php

namespace Database\Seeders;

use App\Models\AccessLevel\AccessLevel;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AccessLevelSeeder::class);
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(EducationLevelSeeder::class);
        $this->call(DocumentTypeSeeder::class);
        $this->call(EmploymentTypeSeeder::class);
        $this->call(AsnafCategorySeeder::class);
        $this->call(DonaturTypeSeeder::class);
        $this->call(DonaturCategorySeeder::class);
        $this->call(PaymentMethodSeeder::class);

        // User::factory(10)->create();

        $testUser = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Tanpa role + access scope, user tidak lolos dua lapis cek Policy
        // (msd-laravel-authorization §4) walau permission sudah ter-seed —
        // menu master data tampil tapi tabelnya selalu kosong (403 dari API).
        $testUser->assignRole('super-admin');

        UserAccess::create([
            'user_id' => $testUser->id,
            'access_level_id' => AccessLevel::where('code', AccessLevel::ALL)->value('id'),
            'organization_unit_id' => null,
            'is_active' => true,
        ]);
    }
}
