<?php

namespace App\Models\Program;

use App\Models\AnnualGoal\AnnualGoal;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use Database\Factories\Program\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Program (docs/prd/feature/16-program-management.md §3.7) — menggantikan total skema lama
 * (master data nama saja, `program_field_id` + `name`). Entitas baru ini kaya: terikat
 * Goals Tahunan, Klaster & Bidang independen, Unit Organisasi level manapun, dan beranak
 * Campaign -> SPP -> Approval.
 *
 * - `cluster_id`/`field_id` independen satu sama lain (BR-PRG-01, dikonfirmasi §2.2) —
 *   TIDAK ada validasi silang antar keduanya di model/service.
 * - `organization_unit_id` boleh unit level manapun (Gerai/Wilayah/Pusat), dikonfirmasi §2.2b.
 * - `program_code` di-generate Service (BR-PRG-02), bukan di model ini.
 * - Data finansial: mutasi lewat Service nanti WAJIB tercatat via
 *   App\Http\Services\AuditService::log() (pola existing proyek ini).
 */
#[Fillable([
    'program_code', 'annual_goal_id', 'cluster_id', 'field_id', 'donatur_category_id', 'organization_unit_id',
    'name', 'description', 'target_amount', 'status',
])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CLOSED = 'closed';

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
        ];
    }

    public function annualGoal(): BelongsTo
    {
        return $this->belongsTo(AnnualGoal::class);
    }

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(ProgramCluster::class, 'cluster_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(ProgramField::class, 'field_id');
    }

    /** Kategori Donatur Program (FR-PRG-11) — sumber auto-add kategori Donatur saat transaksi. */
    public function donaturCategory(): BelongsTo
    {
        return $this->belongsTo(DonaturCategory::class);
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(ProgramCampaign::class);
    }
}
