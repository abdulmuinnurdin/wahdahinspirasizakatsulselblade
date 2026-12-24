<?php

namespace App\Models\AnnualGoal;

use App\Models\Program\Program;
use Database\Factories\AnnualGoal\AnnualGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Goals Tahunan (docs/prd/feature/16-program-management.md §2.1, §3.6). Landing page grup
 * sidebar Program meminta pilih `year` dulu sebelum CRUD (BR-PRG-04) — bukan master data
 * biasa. Data finansial (target_amount): mutasi lewat Service nanti WAJIB tercatat via
 * App\Http\Services\AuditService::log() (pola existing proyek ini, bukan trait otomatis).
 */
#[Fillable(['year', 'name', 'target_amount', 'description', 'status'])]
class AnnualGoal extends Model
{
    /** @use HasFactory<AnnualGoalFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CLOSED = 'closed';

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'target_amount' => 'decimal:2',
        ];
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
