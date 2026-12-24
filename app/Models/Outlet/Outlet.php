<?php

namespace App\Models\Outlet;

use App\Contracts\GlobalMasterData;
use App\Models\City\City;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\Outlet\OutletFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Master data Gerai, di bawah Kota/Kabupaten. */
#[Fillable(['city_id', 'code', 'name', 'is_active'])]
class Outlet extends Model implements GlobalMasterData
{
    /** @use HasFactory<OutletFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'outlets';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
