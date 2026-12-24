<?php

namespace App\Models\AmilTraining;

use App\Models\Amil\Amil;
use App\Models\Document\Document;
use Database\Factories\AmilTraining\AmilTrainingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat pelatihan Amil. `expires_at` dipakai reminder kedaluwarsa. */
#[Fillable(['amil_id', 'name', 'organizer', 'start_date', 'end_date', 'expires_at', 'certificate_number', 'document_id'])]
class AmilTraining extends Model
{
    /** @use HasFactory<AmilTrainingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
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
