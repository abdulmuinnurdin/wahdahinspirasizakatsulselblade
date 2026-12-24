<?php

namespace App\Models\AmilCertification;

use App\Models\Amil\Amil;
use App\Models\Document\Document;
use Database\Factories\AmilCertification\AmilCertificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sertifikasi milik Amil. `expires_at` dipakai reminder kedaluwarsa. */
#[Fillable(['amil_id', 'name', 'issuer', 'certificate_number', 'issued_at', 'expires_at', 'document_id'])]
class AmilCertification extends Model
{
    /** @use HasFactory<AmilCertificationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'datetime',
        ];
    }

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
