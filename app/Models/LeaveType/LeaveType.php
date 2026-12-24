<?php

namespace App\Models\LeaveType;

use App\Contracts\GlobalMasterData;
use Database\Factories\LeaveType\LeaveTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data jenis cuti. */
#[Fillable(['code', 'name', 'is_active'])]
class LeaveType extends Model implements GlobalMasterData
{
    /** @use HasFactory<LeaveTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
