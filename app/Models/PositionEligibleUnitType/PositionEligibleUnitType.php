<?php

namespace App\Models\PositionEligibleUnitType;

use App\Models\Position\Position;
use Database\Factories\PositionEligibleUnitType\PositionEligibleUnitTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** BR-POS-04 (docs/prd/feature/02-master-position.md): whitelist unit_type yang boleh memakai position ini. */
#[Fillable(['position_id', 'unit_type'])]
class PositionEligibleUnitType extends Model
{
    /** @use HasFactory<PositionEligibleUnitTypeFactory> */
    use HasFactory;

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
