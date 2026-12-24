<?php

namespace App\Models\AmilEducation;

use App\Models\Amil\Amil;
use App\Models\EducationLevel\EducationLevel;
use Database\Factories\AmilEducation\AmilEducationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat pendidikan Amil. */
#[Fillable(['amil_id', 'education_level_id', 'institution_name', 'graduation_year'])]
class AmilEducation extends Model
{
    /** @use HasFactory<AmilEducationFactory> */
    use HasFactory;

    /**
     * Laravel's pluralizer treats "education" as uncountable (guesses "amil_education"),
     * tapi migration-nya "amil_educations" — override eksplisit.
     */
    protected $table = 'amil_educations';

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }
}
