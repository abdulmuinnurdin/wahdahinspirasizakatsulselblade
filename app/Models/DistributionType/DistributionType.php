<?php

namespace App\Models\DistributionType;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\DistributionType\DistributionTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data jenis penyaluran, dipakai SPP. */
#[Fillable(['name', 'is_active'])]
class DistributionType extends Model implements GlobalMasterData
{
    /** @use HasFactory<DistributionTypeFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'distribution_types';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
