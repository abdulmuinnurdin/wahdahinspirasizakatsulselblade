<?php

namespace Database\Seeders;

use App\Models\EmploymentType\EmploymentType;
use Illuminate\Database\Seeder;

class EmploymentTypeSeeder extends Seeder
{
    /** PRD fitur 08 §3, keputusan diskusPRD3.txt topik 5. firstOrCreate supaya idempotent. */
    public function run(): void
    {
        $types = [
            ['TETAP', 'Tetap'],
            ['KONTRAK', 'Kontrak'],
            ['HONORER', 'Magang/Honorer'],
        ];

        foreach ($types as [$code, $name]) {
            EmploymentType::firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
