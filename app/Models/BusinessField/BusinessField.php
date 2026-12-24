<?php

namespace App\Models\BusinessField;

use App\Contracts\GlobalMasterData;
use Database\Factories\BusinessField\BusinessFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data bidang usaha, wajib diisi untuk Donatur/Mustahik dengan pekerjaan pengusaha. */
#[Fillable(['name', 'is_active'])]
class BusinessField extends Model implements GlobalMasterData
{
    /** @use HasFactory<BusinessFieldFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
