<?php

namespace App\Models\DonationTransaction;

use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Traits\HasEncryptedRouteBinding;
use Database\Factories\DonationTransaction\DonationTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Transaksi Penghimpunan (GLOSSARY.md, docs/prd/feature/22-penghimpunan-transaksi.md §4.5).
 * Tidak pernah diedit/dihapus (ADR 0003): yang berubah hanya status dan Verifikasi Keuangan.
 */
#[Fillable([
    'transaction_number', 'source', 'organization_unit_id', 'donatur_id', 'zisco_container_id',
    'pickup_schedule_id', 'donatur_category_id',
    'campaign_id', 'payment_method_id', 'receiving_account_id', 'amount', 'received_date',
    'recorded_by', 'is_anonymous', 'notes', 'status', 'proof_disk', 'proof_path', 'proof_original_name',
])]
class DonationTransaction extends Model
{
    use HasEncryptedRouteBinding;

    /** @use HasFactory<DonationTransactionFactory> */
    use HasFactory;

    public const SOURCE_PROGRAM = 'program';

    public const SOURCE_ZISCO = 'zisco';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_CANCEL_REQUESTED = 'cancel_requested';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_SUCCESS, self::STATUS_CANCEL_REQUESTED, self::STATUS_CANCELLED];

    /** Dihitung sebagai "Berhasil" di ringkasan & dashboard Program (BR-PHM-31). */
    public const COUNTED_STATUSES = [self::STATUS_SUCCESS, self::STATUS_CANCEL_REQUESTED];

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function donatur(): BelongsTo
    {
        return $this->belongsTo(Donatur::class);
    }

    /** Pundi/Kotak sumber Transaksi Zisco (§4.5), kosong untuk Transaksi Program. */
    public function ziscoContainer(): BelongsTo
    {
        return $this->belongsTo(ZiscoContainer::class);
    }

    /** Jadwal Penjemputan asal Transaksi Zisco (BR-PHM-14/28). */
    public function pickupSchedule(): BelongsTo
    {
        return $this->belongsTo(PickupSchedule::class);
    }

    public function donaturCategory(): BelongsTo
    {
        return $this->belongsTo(DonaturCategory::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(ProgramCampaign::class, 'campaign_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function receivingAccount(): BelongsTo
    {
        return $this->belongsTo(ReceivingAccount::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(DonationTransactionCancellation::class)->orderBy('id');
    }

    public function openCancellation(): HasOne
    {
        return $this->hasOne(DonationTransactionCancellation::class)->whereNull('decision');
    }

    public function hasProof(): bool
    {
        return $this->proof_path !== null;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'received_date' => 'date',
            'is_anonymous' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }
}
