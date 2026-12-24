<?php

namespace App\Models\DonationTransaction;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan Batal (GLOSSARY.md, docs/prd/feature/22-penghimpunan-transaksi.md §4.6). */
#[Fillable([
    'donation_transaction_id', 'requested_by', 'reason', 'requested_at',
    'decision', 'decided_by', 'decision_note', 'decided_at',
])]
class DonationTransactionCancellation extends Model
{
    public const DECISION_APPROVED = 'approved';

    public const DECISION_REJECTED = 'rejected';

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(DonationTransaction::class, 'donation_transaction_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }
}
