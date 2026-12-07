<?php

namespace App\Models\ProgramCluster;

use App\Models\Concerns\InvalidatesMasterDataCache;
use App\Models\ProgramField\ProgramField;
use Database\Factories\ProgramCluster\ProgramClusterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'is_active'])]
class ProgramCluster extends Model
{
    /** @use HasFactory<ProgramClusterFactory> */
    use HasFactory;
    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'program_clusters';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function programFields(): HasMany
    {
        return $this->hasMany(ProgramField::class);
    }
}
