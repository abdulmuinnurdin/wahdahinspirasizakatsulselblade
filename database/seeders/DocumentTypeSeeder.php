<?php

namespace Database\Seeders;

use App\Models\DocumentType\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    /**
     * PRD fitur 04 §3 + keputusan diskusPRD3.txt topik 3: "Foto" ditambahkan sebagai
     * document_type baru (dual-purpose dengan avatar, lihat fitur 05 FR-AMIL-07a).
     * firstOrCreate supaya idempotent.
     */
    public function run(): void
    {
        $types = [
            ['KTP', 'KTP'],
            ['KK', 'Kartu Keluarga'],
            ['IJAZAH', 'Ijazah'],
            ['SERTIFIKAT_PELATIHAN', 'Sertifikat Pelatihan'],
            ['KONTRAK_KERJA', 'Kontrak Kerja'],
            [DocumentType::PHOTO_CODE, 'Foto'],
        ];

        foreach ($types as [$code, $name]) {
            DocumentType::firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
