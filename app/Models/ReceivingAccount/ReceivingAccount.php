<?php

namespace App\Models\ReceivingAccount;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PaymentMethod\PaymentMethod;
use Database\Factories\ReceivingAccount\ReceivingAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rekening Penerimaan (GLOSSARY.md, docs/prd/feature/22-penghimpunan-transaksi.md §4.2). */
#[Fillable(['payment_method_id', 'account_number', 'account_name', 'organization_unit_id', 'is_active'])]
class ReceivingAccount extends Model
{
    /** @use HasFactory<ReceivingAccountFactory> */
    use HasFactory;

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
