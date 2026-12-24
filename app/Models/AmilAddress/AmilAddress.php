<?php

namespace App\Models\AmilAddress;

use App\Models\Amil\Amil;
use Database\Factories\AmilAddress\AmilAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Alamat milik Amil. Bisa lebih dari satu, dengan penanda alamat utama. */
#[Fillable(['amil_id', 'address_type', 'address', 'postal_code', 'is_primary'])]
class AmilAddress extends Model
{
    /** @use HasFactory<AmilAddressFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class);
    }
}
