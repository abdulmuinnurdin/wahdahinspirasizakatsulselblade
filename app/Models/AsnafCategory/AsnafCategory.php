<?php

namespace App\Models\AsnafCategory;

use Database\Factories\AsnafCategory\AsnafCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'is_active'])]
class AsnafCategory extends Model
{
    /** @use HasFactory<AsnafCategoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
