<?php

namespace App\Models\EmploymentType;

use App\Contracts\GlobalMasterData;
use Database\Factories\EmploymentType\EmploymentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data jenis hubungan kerja Amil. */
#[Fillable(['code', 'name', 'is_active'])]
class EmploymentType extends Model implements GlobalMasterData
{
    /** @use HasFactory<EmploymentTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
