<?php

namespace Database\Seeders;

use App\Models\DonaturType\DonaturType;
use Illuminate\Database\Seeder;

class DonaturTypeSeeder extends Seeder
{
    /**
     * docs/prd/feature/14-master-donatur.md §3.1 (Individu, Institusi) + §17 (Masjid, Toko/Warung,
     * tempat penitipan Kotak Amal PRD 22). firstOrCreate supaya idempotent.
     */
    public function run(): void
    {
        foreach (DonaturType::SEEDED_NAMES as $name) {
            DonaturType::firstOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
