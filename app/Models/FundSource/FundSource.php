<?php

namespace App\Models\FundSource;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\FundSource\FundSourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data sumber dana, dipakai SPP. */
#[Fillable(['name', 'is_active'])]
class FundSource extends Model implements GlobalMasterData
{
    /** @use HasFactory<FundSourceFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'fund_sources';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
