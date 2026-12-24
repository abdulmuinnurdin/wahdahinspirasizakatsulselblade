<?php

namespace App\Models\AmilAssignment;

use App\Models\AmilEmployment\AmilEmployment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Position\Position;
use Database\Factories\AmilAssignment\AmilAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penempatan Amil: keanggotaan, unit, dan jabatan dalam satu periode. Satu Amil bisa punya banyak
 * assignment aktif.
 */
#[Fillable(['organization_member_id', 'organization_unit_id', 'position_id', 'amil_employment_id', 'is_primary', 'status', 'starts_at', 'ends_at', 'reason', 'notes'])]
class AmilAssignment extends Model
{
    /** @use HasFactory<AmilAssignmentFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function organizationMember(): BelongsTo
    {
        return $this->belongsTo(OrganizationMember::class);
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function amilEmployment(): BelongsTo
    {
        return $this->belongsTo(AmilEmployment::class);
    }
}
