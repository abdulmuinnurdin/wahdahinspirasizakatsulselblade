<?php

namespace Database\Factories\AmilDocument;

use App\Models\Amil\Amil;
use App\Models\AmilDocument\AmilDocument;
use App\Models\Document\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmilDocument>
 */
class AmilDocumentFactory extends Factory
{
    protected $model = AmilDocument::class;

    public function definition(): array
    {
        return [
            'amil_id' => Amil::factory(),
            'document_id' => Document::factory(),
        ];
    }
}
