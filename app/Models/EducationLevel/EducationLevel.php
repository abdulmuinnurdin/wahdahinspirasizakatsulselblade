<?php

namespace App\Models\EducationLevel;

use App\Contracts\GlobalMasterData;
use Database\Factories\EducationLevel\EducationLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data tingkat pendidikan, ditampilkan menurut `sort_order`. */
#[Fillable(['code', 'name', 'sort_order', 'is_active'])]
class EducationLevel extends Model implements GlobalMasterData
{
    /** @use HasFactory<EducationLevelFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
