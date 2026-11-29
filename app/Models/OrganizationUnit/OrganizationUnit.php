<?php

namespace App\Models\OrganizationUnit;

use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Outlet\Outlet;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\Province\Province;
use Database\Factories\OrganizationUnit\OrganizationUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'unit_type', 'code', 'name', 'country_id', 'province_id', 'city_id', 'outlet_id', 'is_active'])]
class OrganizationUnit extends Model
{
    /** @use HasFactory<OrganizationUnitFactory> */
    use HasFactory;

    public const TYPE_COUNTRY = 'country';

    public const TYPE_PROVINCE = 'province';

    public const TYPE_CITY = 'city';

    public const TYPE_OUTLET = 'outlet';

    /** Peta unit_type anak => unit_type parent yang wajib (BR-ORG-02/03/04). Country tidak punya parent. */
    public const EXPECTED_PARENT_TYPE = [
        self::TYPE_COUNTRY => null,
        self::TYPE_PROVINCE => self::TYPE_COUNTRY,
        self::TYPE_CITY => self::TYPE_PROVINCE,
        self::TYPE_OUTLET => self::TYPE_CITY,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function ancestorClosures(): HasMany
    {
        return $this->hasMany(OrganizationUnitClosure::class, 'descendant_id');
    }

    public function descendantClosures(): HasMany
    {
        return $this->hasMany(OrganizationUnitClosure::class, 'ancestor_id');
    }
}
