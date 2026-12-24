<?php

namespace App\Models\ProgramCampaign;

use App\Models\Program\Program;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use Database\Factories\ProgramCampaign\ProgramCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Campaign/Kegiatan di bawah Program (docs/prd/feature/16-program-management.md §3.8).
 * Data finansial: mutasi lewat Service nanti WAJIB tercatat via
 * App\Http\Services\AuditService::log() (pola existing proyek ini).
 */
#[Fillable(['program_id', 'name', 'start_date', 'end_date', 'target_amount', 'description', 'status'])]
class ProgramCampaign extends Model
{
    /** @use HasFactory<ProgramCampaignFactory> */
    use HasFactory;

    public const STATUS_PLANNED = 'planned';

    public const STATUS_ONGOING = 'ongoing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PLANNED, self::STATUS_ONGOING, self::STATUS_COMPLETED, self::STATUS_CANCELLED,
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'target_amount' => 'decimal:2',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(ProgramDisbursement::class, 'campaign_id');
    }
}
