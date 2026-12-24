<?php

namespace App\Models\AccessLevel;

use App\Models\Concerns\InvalidatesAccessScopeCache;
use Database\Factories\AccessLevel\AccessLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Tingkat access scope: ALL, COUNTRY, PROVINCE, atau LOCAL. Menentukan jenis unit yang boleh
 * dipilih di UserAccess.
 */
#[Fillable(['code', 'name'])]
class AccessLevel extends Model
{
    /** @use HasFactory<AccessLevelFactory> */
    use HasFactory, InvalidatesAccessScopeCache;

    public const ALL = 'ALL';

    public const COUNTRY = 'COUNTRY';

    public const PROVINCE = 'PROVINCE';

    public const LOCAL = 'LOCAL';
}
