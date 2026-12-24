<?php

namespace App\Models\Country;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use App\Models\Province\Province;
use Database\Factories\Country\CountryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Master data Negara, tingkat teratas wilayah. */
#[Fillable(['code', 'name', 'is_active'])]
class Country extends Model implements GlobalMasterData
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'countries';
    }

    /** List Provinsi memuat negara induknya (`include=country`). */
    public function masterDataCacheDependents(): array
    {
        return ['provinces'];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function provinces(): HasMany
    {
        return $this->hasMany(Province::class);
    }
}
