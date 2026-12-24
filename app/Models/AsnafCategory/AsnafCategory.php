<?php

namespace App\Models\AsnafCategory;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\AsnafCategory\AsnafCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data golongan penerima zakat (asnaf), dipakai SPP. */
#[Fillable(['name', 'is_active'])]
class AsnafCategory extends Model implements GlobalMasterData
{
    /** @use HasFactory<AsnafCategoryFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'asnaf_categories';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
