<?php

namespace App\Models\AmilFamilyMember;

use App\Models\Amil\Amil;
use Database\Factories\AmilFamilyMember\AmilFamilyMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Anggota keluarga Amil. */
#[Fillable(['amil_id', 'relationship_type', 'name', 'date_of_birth', 'notes'])]
class AmilFamilyMember extends Model
{
    /** @use HasFactory<AmilFamilyMemberFactory> */
    use HasFactory;

    public const RELATIONSHIP_WIFE = 'istri';

    public const RELATIONSHIP_CHILD = 'anak';

    public const RELATIONSHIP_PARENT = 'orang_tua';

    public const RELATIONSHIP_SIBLING = 'saudara';

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }
}
