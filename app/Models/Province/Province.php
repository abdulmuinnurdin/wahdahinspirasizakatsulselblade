<?php

namespace App\Models\Province;

use App\Contracts\GlobalMasterData;
use App\Models\City\City;
use App\Models\Concerns\InvalidatesMasterDataCache;
use App\Models\Country\Country;
use Database\Factories\Province\ProvinceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Master data Provinsi, di bawah Negara. */
#[Fillable(['country_id', 'code', 'name', 'is_active'])]
class Province extends Model implements GlobalMasterData
{
    /** @use HasFactory<ProvinceFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'provinces';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
