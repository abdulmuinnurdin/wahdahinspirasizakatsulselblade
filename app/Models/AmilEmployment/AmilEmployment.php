<?php

namespace App\Models\AmilEmployment;

use App\Models\Amil\Amil;
use App\Models\EmploymentType\EmploymentType;
use Database\Factories\AmilEmployment\AmilEmploymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hubungan kerja (kontrak) Amil, terpisah dari keanggotaan dan penempatan. `ends_at` dipakai
 * reminder kedaluwarsa.
 */
#[Fillable(['amil_id', 'employment_type_id', 'status', 'starts_at', 'ends_at', 'contract_number', 'notes'])]
class AmilEmployment extends Model
{
    /** @use HasFactory<AmilEmploymentFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }

    public function employmentType(): BelongsTo
    {
        return $this->belongsTo(EmploymentType::class);
    }
}
