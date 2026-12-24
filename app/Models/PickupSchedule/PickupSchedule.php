<?php

namespace App\Models\PickupSchedule;

use App\Models\Amil\Amil;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use Database\Factories\PickupSchedule\PickupScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jadwal Penjemputan (GLOSSARY.md, docs/prd/feature/22-penghimpunan-transaksi.md §4.4). Semua
 * kolom hanya diisi PickupScheduleService (FormRequest tidak menerima status/origin).
 * Status Terlambat tidak disimpan: `scheduled` + `scheduled_date < hari ini` (isOverdue()).
 */
#[Fillable([
    'zisco_container_id', 'scheduled_date', 'amil_id', 'origin', 'status',
    'completed_at', 'collected_amount', 'collected_by_amil_id', 'donation_transaction_id',
    'postponed_reason', 'rescheduled_schedule_id', 'created_by',
])]
class PickupSchedule extends Model
{
    /** @use HasFactory<PickupScheduleFactory> */
    use HasFactory;

    public const ORIGIN_AUTO = 'auto';

    public const ORIGIN_MANUAL = 'manual';

    public const ORIGINS = [self::ORIGIN_AUTO, self::ORIGIN_MANUAL];

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_POSTPONED = 'postponed';

    public const STATUSES = [self::STATUS_SCHEDULED, self::STATUS_COMPLETED, self::STATUS_POSTPONED];

    /** Status tampilan untuk filter FR-PHM-05: `overdue` dihitung, sisanya kolom status. */
    public const DISPLAY_OVERDUE = 'overdue';

    public const FILTER_STATUSES = [self::STATUS_SCHEDULED, self::DISPLAY_OVERDUE, self::STATUS_COMPLETED, self::STATUS_POSTPONED];

    /**
     * Alasan penundaan oleh sistem saat Pundi/Kotak tidak aktif lagi (BR-PHM-07). Disimpan
     * sebagai translation key supaya tampil sesuai bahasa pembaca (msd-laravel-i18n).
     */
    public const SYSTEM_REASONS = [
        ZiscoContainer::STATUS_WITHDRAWN => 'penghimpunan.pickup_schedules.system_reason_withdrawn',
        ZiscoContainer::STATUS_LOST_DAMAGED => 'penghimpunan.pickup_schedules.system_reason_lost_damaged',
    ];

    protected function casts(): array
    {
        return [
            'zisco_container_id' => 'integer',
            'amil_id' => 'integer',
            'scheduled_date' => 'date',
            'completed_at' => 'datetime',
            'collected_amount' => 'decimal:2',
        ];
    }

    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function isOverdue(): bool
    {
        return $this->isScheduled() && $this->scheduled_date !== null && $this->scheduled_date->lt(today());
    }

    /** `overdue` untuk jadwal terbuka yang lewat tanggal, selain itu kolom status. */
    public function displayStatus(): string
    {
        return $this->isOverdue() ? self::DISPLAY_OVERDUE : $this->status;
    }

    public function isSystemPostponed(): bool
    {
        return in_array($this->postponed_reason, self::SYSTEM_REASONS, true);
    }

    /** @param  Builder<PickupSchedule>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', self::STATUS_SCHEDULED);
    }

    public function ziscoContainer(): BelongsTo
    {
        return $this->belongsTo(ZiscoContainer::class);
    }

    /** Petugas Penjemputan (GLOSSARY.md). */
    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }

    public function collectedByAmil(): BelongsTo
    {
        return $this->belongsTo(Amil::class, 'collected_by_amil_id');
    }

    public function donationTransaction(): BelongsTo
    {
        return $this->belongsTo(DonationTransaction::class);
    }

    /**
     * Semua Transaksi Zisco jadwal ini: hasil pertama dan transaksi koreksi (BR-PHM-28).
     * `donationTransaction()` tetap menunjuk transaksi hasil pertama.
     */
    public function donationTransactions(): HasMany
    {
        return $this->hasMany(DonationTransaction::class);
    }

    public function rescheduledSchedule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_schedule_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
