<?php

namespace App\Models\PaymentMethod;

use App\Contracts\GlobalMasterData;
use App\Models\Concerns\InvalidatesMasterDataCache;
use Database\Factories\PaymentMethod\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Metode Pembayaran (GLOSSARY.md, docs/prd/feature/22-penghimpunan-transaksi.md §4.1). */
#[Fillable(['group', 'name', 'is_active'])]
class PaymentMethod extends Model implements GlobalMasterData
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    use InvalidatesMasterDataCache;

    public const GROUP_CASH = 'cash';

    public const GROUP_EWALLET_QRIS = 'ewallet_qris';

    public const GROUP_BANK_TRANSFER = 'bank_transfer';

    public const GROUPS = [self::GROUP_CASH, self::GROUP_EWALLET_QRIS, self::GROUP_BANK_TRANSFER];

    /** Grup yang boleh ditambah admin. Grup cash hanya berisi satu baris "Tunai" dari seeder (BR-PHM-03). */
    public const CREATABLE_GROUPS = [self::GROUP_EWALLET_QRIS, self::GROUP_BANK_TRANSFER];

    public const CASH_NAME = 'Tunai';

    /** Seed awal (§4.1): grup => daftar nama. */
    public const SEEDED = [
        self::GROUP_CASH => [self::CASH_NAME],
        self::GROUP_EWALLET_QRIS => ['QRIS', 'DANA', 'OVO', 'GoPay', 'LinkAja'],
        self::GROUP_BANK_TRANSFER => ['BSI', 'Bank Muamalat', 'BCA Syariah', 'CIMB Niaga Syariah', 'Maybank', 'BNI', 'Mandiri', 'BRI'],
    ];

    public function masterDataCacheModule(): string
    {
        return 'payment_methods';
    }

    public function isCash(): bool
    {
        return $this->group === self::GROUP_CASH;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
