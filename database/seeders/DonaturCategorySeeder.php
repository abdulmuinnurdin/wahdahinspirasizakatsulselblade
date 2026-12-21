<?php

namespace Database\Seeders;

use App\Models\DonaturCategory\DonaturCategory;
use Illuminate\Database\Seeder;

class DonaturCategorySeeder extends Seeder
{
    /** .prd/feature/14-master-donatur.md §16.3 — kategori awal. firstOrCreate supaya idempotent. */
    public function run(): void
    {
        foreach (['Zakat', 'Infaq Tidak Terikat', 'Infaq Terikat'] as $name) {
            DonaturCategory::firstOrCreate(['name' => $name], ['is_active' => true]);
        }

        // DatabaseSeeder memakai WithoutModelEvents, jadi cache list tidak ter-forget otomatis.
        (new DonaturCategory)->forgetMasterDataListCache();
    }
}
