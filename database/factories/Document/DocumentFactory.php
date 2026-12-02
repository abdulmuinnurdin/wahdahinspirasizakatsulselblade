<?php

namespace Database\Factories\Document;

use App\Models\Document\Document;
use App\Models\DocumentType\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'document_type_id' => DocumentType::factory(),
            'path' => 'documents/'.fake()->uuid().'.pdf',
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1024, 1024 * 1024),
            'expires_at' => null,
        ];
    }
}
