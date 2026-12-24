<?php

namespace App\Models\ProgramCluster;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\ProgramCluster\ProgramClusterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Independen terhadap ProgramField (docs/prd/feature/16-program-management.md §2.2,
 * dikonfirmasi) — tidak ada lagi relasi `programFields()`, beda dari implementasi awal.
 */
#[Fillable(['name', 'is_active'])]
class ProgramCluster extends Model implements GlobalMasterData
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
}
