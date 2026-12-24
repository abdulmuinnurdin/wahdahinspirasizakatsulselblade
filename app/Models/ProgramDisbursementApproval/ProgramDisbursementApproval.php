<?php

namespace App\Models\ProgramDisbursementApproval;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\User;
use Database\Factories\ProgramDisbursementApproval\ProgramDisbursementApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 1 baris per approver per tier (docs/prd/feature/16-program-management.md §3.10) — unanimous
 * per tier dikonfirmasi user: tier dianggap approved hanya setelah SEMUA baris tier tsb
 * `approved` (BR-PRG-08). Baris INI SENDIRI adalah log audit keputusan approval
 * (BR-PRG-10) — tidak perlu dobel dicatat lewat AuditService.
 *
 * - `superseded`: approver kehilangan permission sebelum sempat memutuskan, baris
 *   dibatalkan (bukan dihapus), baris pengganti dibuat untuk user baru (BR-PRG-10c).
 * - Tier tanpa approver sama sekali TIDAK menghasilkan baris di sini (auto-skip, BR-PRG-10b).
 */
#[Fillable([
    'disbursement_id', 'organization_unit_id', 'tier_order', 'approver_user_id',
    'decision', 'decision_note', 'decided_at',
])]
class ProgramDisbursementApproval extends Model
{
    /** @use HasFactory<ProgramDisbursementApprovalFactory> */
    use HasFactory;

    public const DECISION_PENDING = 'pending';

    public const DECISION_APPROVED = 'approved';

    public const DECISION_REJECTED = 'rejected';

    public const DECISION_SUPERSEDED = 'superseded';

    protected function casts(): array
    {
        return [
            'tier_order' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function disbursement(): BelongsTo
    {
        return $this->belongsTo(ProgramDisbursement::class, 'disbursement_id');
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }
}
