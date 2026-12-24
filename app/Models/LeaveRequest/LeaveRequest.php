<?php

namespace App\Models\LeaveRequest;

use App\Models\Amil\Amil;
use App\Models\LeaveType\LeaveType;
use App\Models\User;
use Database\Factories\LeaveRequest\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan cuti Amil: pending, lalu disetujui atau ditolak oleh approver. */
#[Fillable(['amil_id', 'leave_type_id', 'start_date', 'end_date', 'status', 'approver_user_id', 'reason', 'rejection_reason'])]
class LeaveRequest extends Model
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }

    /** BR-LEAVE-05: sudah diproses (bukan pending lagi) tidak boleh dihapus/diubah ulang. */
    public function isProcessed(): bool
    {
        return $this->status !== self::STATUS_PENDING;
    }
}
