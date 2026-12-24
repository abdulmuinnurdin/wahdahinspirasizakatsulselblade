<?php

namespace App\Models\DocumentType;

use App\Contracts\GlobalMasterData;
use Database\Factories\DocumentType\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Master data jenis dokumen. Jenis berkode PHOTO_CODE bisa dijadikan avatar Amil. */
#[Fillable(['code', 'name', 'is_active'])]
class DocumentType extends Model implements GlobalMasterData
{
    /** @use HasFactory<DocumentTypeFactory> */
    use HasFactory;

    public const PHOTO_CODE = 'FOTO';

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
