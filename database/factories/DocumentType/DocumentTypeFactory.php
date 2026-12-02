<?php

namespace Database\Factories\DocumentType;

use App\Models\DocumentType\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    protected $model = DocumentType::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('DOC-????'),
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
