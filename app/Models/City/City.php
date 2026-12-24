<?php

namespace App\Models\City;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use Database\Factories\City\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Master data Kota/Kabupaten, di bawah Provinsi. */
#[Fillable(['province_id', 'code', 'name', 'is_active'])]
class City extends Model implements GlobalMasterData
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'cities';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }
}
