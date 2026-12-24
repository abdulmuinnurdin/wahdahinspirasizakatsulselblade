<?php

namespace Database\Seeders;

use App\Models\DonaturCategory\DonaturCategory;
use Illuminate\Database\Seeder;

class DonaturCategorySeeder extends Seeder
{
    /** docs/prd/feature/14-master-donatur.md §16.3 + §17 — kategori awal beserta fund_type. Idempotent. */
    public function run(): void
    {
        foreach (DonaturCategory::SEEDED as $name => $fundType) {
            $category = DonaturCategory::firstOrCreate(['name' => $name], ['is_active' => true]);

            // fund_type tidak fillable (§17); isi hanya kalau belum ada, tanpa menimpa.
            if ($category->fund_type === null
                && ! DonaturCategory::query()->where('fund_type', $fundType)->exists()) {
                $category->forceFill(['fund_type' => $fundType])->save();
            }
        }

        // DatabaseSeeder memakai WithoutModelEvents, jadi cache list tidak ter-forget otomatis.
        (new DonaturCategory)->forgetMasterDataListCache();
    }
}
