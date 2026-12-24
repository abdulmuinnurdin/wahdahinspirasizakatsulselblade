<?php

namespace App\Models\DonaturCategory;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\DonaturCategory\DonaturCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Master data Kategori Donatur. Yang punya `fund_type` adalah Jenis Dana dan tidak boleh
 * dinonaktifkan.
 */
#[Fillable(['name', 'is_active'])]
class DonaturCategory extends Model implements GlobalMasterData
{
    /** @use HasFactory<DonaturCategoryFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    /** Jenis Dana (GLOSSARY.md, PRD 22 §4.7). Kolom `fund_type` tidak fillable: hanya diisi seeder/migration. */
    public const FUND_TYPE_ZAKAT = 'zakat';

    public const FUND_TYPE_INFAQ_RESTRICTED = 'infaq_restricted';

    public const FUND_TYPE_INFAQ_UNRESTRICTED = 'infaq_unrestricted';

    /** Seed awal: nama => fund_type. */
    public const SEEDED = [
        'Zakat' => self::FUND_TYPE_ZAKAT,
        'Infaq Tidak Terikat' => self::FUND_TYPE_INFAQ_UNRESTRICTED,
        'Infaq Terikat' => self::FUND_TYPE_INFAQ_RESTRICTED,
    ];

    /** BR-DNT-24: kategori Jenis Dana dipakai aturan PRD 22, jadi tidak boleh dinonaktifkan. */
    public function isFundType(): bool
    {
        return $this->fund_type !== null;
    }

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
