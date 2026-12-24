<?php

namespace App\Models\Document;

use App\Models\DocumentType\DocumentType;
use Database\Factories\Document\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Metadata file dokumen yang diunggah. Lokasi file ada di `path`, dan `expires_at` dipakai
 * reminder kedaluwarsa.
 */
#[Fillable(['document_type_id', 'path', 'original_name', 'mime_type', 'size', 'expires_at'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }
}
