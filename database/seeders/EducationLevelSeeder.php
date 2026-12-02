<?php

namespace Database\Seeders;

use App\Models\EducationLevel\EducationLevel;
use Illuminate\Database\Seeder;

class EducationLevelSeeder extends Seeder
{
    /**
     * PRD fitur 04 §3 + keputusan diskusPRD3.txt topik 4: breakdown lengkap,
     * bukan "PT" generik. firstOrCreate supaya idempotent.
     */
    public function run(): void
    {
        $levels = [
            ['SD', 'SD', 1],
            ['SMP', 'SMP', 2],
            ['SMA', 'SMA/SMK', 3],
            ['D3', 'D3', 4],
            ['S1', 'S1', 5],
            ['S2', 'S2', 6],
            ['S3', 'S3', 7],
        ];

        foreach ($levels as [$code, $name, $sortOrder]) {
            EducationLevel::firstOrCreate(['code' => $code], ['name' => $name, 'sort_order' => $sortOrder]);
        }
    }
}
