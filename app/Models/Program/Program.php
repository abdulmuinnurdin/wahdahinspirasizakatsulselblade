<?php

namespace App\Models\Program;

use App\Models\Concerns\InvalidatesMasterDataCache;
use App\Models\ProgramField\ProgramField;
use Database\Factories\Program\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['program_field_id', 'name', 'is_active'])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;
    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'programs';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function programField(): BelongsTo
    {
        return $this->belongsTo(ProgramField::class);
    }
}
