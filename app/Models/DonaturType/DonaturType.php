<?php

namespace App\Models\DonaturType;

use App\Contracts\GlobalMasterData;
use Database\Factories\DonaturType\DonaturTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data jenis Donatur: individu, institusi, masjid, dan seterusnya. */
#[Fillable(['name', 'is_active'])]
class DonaturType extends Model implements GlobalMasterData
{
    /** @use HasFactory<DonaturTypeFactory> */
    use HasFactory;

    /** Jenis perorangan. Kotak Amal hanya boleh dititipkan ke jenis selain ini (PRD 22 BR-PHM-05). */
    public const NAME_INDIVIDUAL = 'Individu';

    /** Seed awal (docs/prd/feature/14-master-donatur.md §3.1 + §17). */
    public const SEEDED_NAMES = [self::NAME_INDIVIDUAL, 'Institusi', 'Masjid', 'Toko/Warung'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
