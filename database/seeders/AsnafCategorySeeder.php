<?php

namespace Database\Seeders;

use App\Models\AsnafCategory\AsnafCategory;
use Illuminate\Database\Seeder;

class AsnafCategorySeeder extends Seeder
{
    /** docs/prd/feature/16-program-management.md §3.3 — 8 asnaf. firstOrCreate supaya idempotent. */
    public function run(): void
    {
        $names = [
            'Fakir', 'Miskin', 'Amil', 'Muallaf',
            'Riqab', 'Gharimin', 'Fisabilillah', 'Ibnu Sabil',
        ];

        foreach ($names as $name) {
            AsnafCategory::firstOrCreate(['name' => $name], ['is_active' => true]);
        }

        // DatabaseSeeder memakai WithoutModelEvents, jadi cache list tidak ter-forget otomatis.
        (new AsnafCategory)->forgetMasterDataListCache();
    }
}
