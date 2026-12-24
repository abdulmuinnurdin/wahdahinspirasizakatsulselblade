<?php

namespace App\Models\AmilDocument;

use App\Models\Amil\Amil;
use App\Models\Document\Document;
use Database\Factories\AmilDocument\AmilDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penghubung Amil dengan file di Document. */
#[Fillable(['amil_id', 'document_id'])]
class AmilDocument extends Model
{
    /** @use HasFactory<AmilDocumentFactory> */
    use HasFactory;

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
