<?php

namespace App\Models\ProgramField;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\ProgramField\ProgramFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Independen terhadap ProgramCluster (docs/prd/feature/16-program-management.md §2.2,
 * dikonfirmasi) — TIDAK ada lagi `program_cluster_id`/relasi `programCluster()`, beda dari
 * implementasi awal yang dependent. Relasi `programs()` lama juga dihapus — Program kini
 * entitas kaya yang memilih `field_id` independen (lihat App\Models\Program\Program).
 */
#[Fillable(['name', 'is_active'])]
class ProgramField extends Model implements GlobalMasterData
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
}
