<?php

namespace App\Models\ZiscoContainer;

use App\Models\Amil\Amil;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Traits\HasEncryptedRouteBinding;
use Database\Factories\ZiscoContainer\ZiscoContainerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pundi Sedekah dan Kotak Amal (GLOSSARY.md, docs/prd/feature/22-penghimpunan-transaksi.md §4.3).
 * `code` dan `status` hanya diisi ZiscoContainerService (FormRequest tidak memvalidasinya).
 */
#[Fillable([
    'type', 'code', 'donatur_id', 'organization_unit_id', 'status', 'status_changed_at', 'status_note',
    'pickup_interval_days', 'preferred_amil_id', 'placed_at', 'location_note', 'created_by',
])]
class ZiscoContainer extends Model
{
    /** @use HasFactory<ZiscoContainerFactory> */
    use HasEncryptedRouteBinding, HasFactory;

    public const TYPE_PUNDI = 'pundi';

    public const TYPE_KOTAK_AMAL = 'kotak_amal';

    public const TYPES = [self::TYPE_PUNDI, self::TYPE_KOTAK_AMAL];

    /** Prefix kode otomatis, urutan terpisah per type (§4.3). */
    public const CODE_PREFIXES = [self::TYPE_PUNDI => 'PS', self::TYPE_KOTAK_AMAL => 'KA'];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_WITHDRAWN = 'withdrawn';

    public const STATUS_LOST_DAMAGED = 'lost_damaged';

    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_WITHDRAWN, self::STATUS_LOST_DAMAGED];

    public const DEFAULT_PICKUP_INTERVAL_DAYS = 30;

    protected function casts(): array
    {
        return [
            'placed_at' => 'date',
            'status_changed_at' => 'datetime',
            'pickup_interval_days' => 'integer',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function donatur(): BelongsTo
    {
        return $this->belongsTo(Donatur::class);
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    /** Petugas Langganan (GLOSSARY.md), opsional. */
    public function preferredAmil(): BelongsTo
    {
        return $this->belongsTo(Amil::class, 'preferred_amil_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pickupSchedules(): HasMany
    {
        return $this->hasMany(PickupSchedule::class);
    }

    /** Transaksi Zisco dari Pundi/Kotak ini (History Pundi/Kotak, FR-PHM-03/04). */
    public function donationTransactions(): HasMany
    {
        return $this->hasMany(DonationTransaction::class);
    }

    /** Jadwal terbuka (`scheduled`), paling banyak satu (BR-PHM-12). */
    public function openPickupSchedule(): HasOne
    {
        return $this->hasOne(PickupSchedule::class)->where('status', PickupSchedule::STATUS_SCHEDULED);
    }
}
