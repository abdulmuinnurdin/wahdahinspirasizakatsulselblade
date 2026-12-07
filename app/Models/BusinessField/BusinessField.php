<?php

namespace App\Models\BusinessField;

use Database\Factories\BusinessField\BusinessFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'is_active'])]
class BusinessField extends Model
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
