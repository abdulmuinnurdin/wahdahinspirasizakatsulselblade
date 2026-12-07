<?php

namespace App\Models\ProgramField;

use App\Models\Concerns\InvalidatesMasterDataCache;
use App\Models\Program\Program;
use App\Models\ProgramCluster\ProgramCluster;
use Database\Factories\ProgramField\ProgramFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['program_cluster_id', 'name', 'is_active'])]
class ProgramField extends Model
{
    /** @use HasFactory<ProgramFieldFactory> */
    use HasFactory;
    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'program_fields';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function programCluster(): BelongsTo
    {
        return $this->belongsTo(ProgramCluster::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
