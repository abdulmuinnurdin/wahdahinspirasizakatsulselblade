<?php

namespace Database\Seeders;

use App\Models\AccessLevel\AccessLevel;
use Illuminate\Database\Seeder;

class AccessLevelSeeder extends Seeder
{
    /**
     * PRD fitur 03 §3: ALL, COUNTRY, PROVINCE, LOCAL. firstOrCreate supaya idempotent
     * (sesuai skill msd-laravel-authorization), aman dijalankan berulang.
     */
    public function run(): void
    {
        $levels = [
            [AccessLevel::ALL, 'All Organization'],
            [AccessLevel::COUNTRY, 'Country'],
            [AccessLevel::PROVINCE, 'Province'],
            [AccessLevel::LOCAL, 'Local (City/Outlet)'],
        ];

        foreach ($levels as [$code, $name]) {
            AccessLevel::firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
