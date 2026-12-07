<?php

namespace App\Models\Occupation;

use Database\Factories\Occupation\OccupationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'is_entrepreneur', 'is_active'])]
class Occupation extends Model
{
    /** @use HasFactory<OccupationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_entrepreneur' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
