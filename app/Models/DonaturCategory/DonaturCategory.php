<?php

namespace App\Models\DonaturCategory;

use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\DonaturCategory\DonaturCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'is_active'])]
class DonaturCategory extends Model
{
    /** @use HasFactory<DonaturCategoryFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public function masterDataCacheModule(): string
    {
        return 'donatur_categories';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
