<?php

namespace App\Models\ProgramDisbursement;

use App\Models\AsnafCategory\AsnafCategory;
use App\Models\DistributionType\DistributionType;
use App\Models\FundSource\FundSource;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursementApproval\ProgramDisbursementApproval;
use App\Models\User;
use Database\Factories\ProgramDisbursement\ProgramDisbursementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * SPP — Surat Permintaan Pencairan (docs/prd/feature/16-program-management.md §3.9).
 *
 * - `campaign_id` WAJIB (BR-PRG-05) — tidak ada SPP tanpa Kegiatan.
 * - `organization_unit_id` diisi dari unit user login saat submit (BR-PRG-06), bukan input
 *   manual — Service yang mengisi, bukan default di model.
 * - `current_tier_organization_unit_id` null = proses sudah final (approved/rejected).
 * - Data finansial: SEMUA mutasi status/approval WAJIB tercatat via
 *   App\Http\Services\AuditService::log() dari dalam Service (pola existing proyek ini,
 *   dipanggil eksplisit DI DALAM transaction yang sama, bukan trait otomatis) — selain itu
 *   `program_disbursement_approvals` sendiri sudah menjadi log keputusan per approver
 *   (BR-PRG-10).
 * - Perubahan status (approve/reject/disbursed) WAJIB lewat Service dengan
 *   `lockForUpdate()` di dalam transaction (msd-laravel-row-locking) — TIDAK ADA query
 *   update langsung ke kolom status di luar Service begitu Service-nya dibangun.
 */
#[Fillable([
    'disbursement_code', 'campaign_id', 'organization_unit_id', 'submitted_by', 'activity_date',
    'asnaf_category_id', 'mustahik_count', 'pm_count', 'requested_amount',
    'fund_source_id', 'distribution_type_id', 'notes', 'status',
    'current_tier_organization_unit_id', 'disbursed_at', 'disbursed_by',
])]
class ProgramDisbursement extends Model
{
    /** @use HasFactory<ProgramDisbursementFactory> */
    use HasFactory;

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_DISBURSED = 'disbursed';

    public const STATUSES = [
        self::STATUS_SUBMITTED, self::STATUS_IN_REVIEW, self::STATUS_APPROVED,
        self::STATUS_REJECTED, self::STATUS_DISBURSED,
    ];

    /** Status yang masih dalam proses approval (belum final). */
    public const IN_PROGRESS_STATUSES = [self::STATUS_SUBMITTED, self::STATUS_IN_REVIEW];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'mustahik_count' => 'integer',
            'pm_count' => 'integer',
            'requested_amount' => 'decimal:2',
            'disbursed_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(ProgramCampaign::class, 'campaign_id');
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function currentTierOrganizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'current_tier_organization_unit_id');
    }

    public function asnafCategory(): BelongsTo
    {
        return $this->belongsTo(AsnafCategory::class);
    }

    public function fundSource(): BelongsTo
    {
        return $this->belongsTo(FundSource::class);
    }

    public function distributionType(): BelongsTo
    {
        return $this->belongsTo(DistributionType::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function isInProgress(): bool
    {
        return in_array($this->status, self::IN_PROGRESS_STATUSES, true);
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ProgramDisbursementApproval::class, 'disbursement_id');
    }
}
