<?php

namespace App\Models\Position;

use App\Contracts\GlobalMasterData;
use App\Models\PositionEligibleUnitType\PositionEligibleUnitType;
use Database\Factories\Position\PositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Master data jabatan/amanah, bisa dibatasi untuk jenis unit tertentu. */
#[Fillable(['code', 'name', 'is_active'])]
class Position extends Model implements GlobalMasterData
{
    /** @use HasFactory<PositionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function eligibleUnitTypes(): HasMany
    {
        return $this->hasMany(PositionEligibleUnitType::class)->orderBy('unit_type');
    }

    /**
     * BR-POS-04: tanpa baris eligibility sama sekali = eligible di semua unit_type.
     * Memerlukan relasi `eligibleUnitTypes` sudah di-eager-load oleh caller.
     */
    public function isEligibleForUnitType(string $unitType): bool
    {
        return $this->eligibleUnitTypes->isEmpty()
            || $this->eligibleUnitTypes->contains('unit_type', $unitType);
    }
}
