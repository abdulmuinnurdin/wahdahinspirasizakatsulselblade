<?php

namespace Database\Seeders;

use App\Models\PaymentMethod\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /** docs/prd/feature/22-penghimpunan-transaksi.md §4.1 — firstOrCreate supaya idempotent. */
    public function run(): void
    {
        foreach (PaymentMethod::SEEDED as $group => $names) {
            foreach ($names as $name) {
                PaymentMethod::firstOrCreate(['group' => $group, 'name' => $name], ['is_active' => true]);
            }
        }

        // DatabaseSeeder memakai WithoutModelEvents, jadi cache list tidak ter-forget otomatis.
        (new PaymentMethod)->forgetMasterDataListCache();
    }
}
