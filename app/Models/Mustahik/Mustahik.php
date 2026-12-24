<?php

namespace App\Models\Mustahik;

use App\Models\BusinessField\BusinessField;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Occupation\Occupation;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Traits\HasEncryptedRouteBinding;
use Database\Factories\Mustahik\MustahikFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * docs/prd/feature/15-master-mustahik.md §3.1. `nik`/`no_kk`/`phone` Mode A (encrypt-only,
 * tanpa blind-index — BR-MHK-05/06). Beda dari `donaturs.phone` yang plaintext: Mustahik
 * tidak punya requirement search-by-phone, jadi `phone` di sini SENGAJA dienkripsi.
 * `total_family_income` read-only — hanya ditulis lewat MustahikService (BR-MHK-07).
 */
#[Fillable([
    'mustahik_code', 'name', 'ktp_address', 'domicile_address',
    'country_id', 'province_id', 'city_id', 'district_name', 'village_name', 'hamlet',
    'rt', 'rw', 'postal_code', 'latitude', 'longitude', 'domicile_status', 'outlet_id',
    'phone', 'status',
    'home_photo_disk', 'home_photo_path', 'home_photo_original_name',
    'gender', 'birth_place', 'birth_date', 'religion', 'nik', 'no_kk',
    'ktp_photo_disk', 'ktp_photo_path', 'ktp_photo_original_name',
    'kk_photo_disk', 'kk_photo_path', 'kk_photo_original_name',
    'marital_status',
    'profile_photo_disk', 'profile_photo_path', 'profile_photo_original_name',
    'residency_status',
    'head_of_family_name', 'relationship_to_head', 'family_member_count', 'dependent_count',
    'children_count', 'schooling_children_count', 'dropout_children_count', 'elderly_count',
    'disabled_member_count', 'unemployed_member_count', 'orphan_status',
    'occupation_id', 'secondary_occupation', 'employment_status', 'workplace_name',
    'business_field_id', 'primary_income', 'additional_income', 'spouse_income',
    'family_member_income', 'total_family_income', 'food_expense', 'education_expense',
    'health_expense', 'housing_expense', 'transportation_expense', 'debt_amount',
    'debt_source', 'productive_assets', 'nonproductive_assets',
])]
class Mustahik extends Model
{
    /** @use HasFactory<MustahikFactory> */
    use HasEncryptedRouteBinding, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** NIK, nomor KK, dan telepon terenkripsi di database, jadi tidak bisa dicari dengan WHERE. */
    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'no_kk' => 'encrypted',
            'phone' => 'encrypted',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'birth_date' => 'date',
            'primary_income' => 'decimal:2',
            'additional_income' => 'decimal:2',
            'spouse_income' => 'decimal:2',
            'family_member_income' => 'decimal:2',
            'total_family_income' => 'decimal:2',
            'food_expense' => 'decimal:2',
            'education_expense' => 'decimal:2',
            'health_expense' => 'decimal:2',
            'housing_expense' => 'decimal:2',
            'transportation_expense' => 'decimal:2',
            'debt_amount' => 'decimal:2',
            'family_member_count' => 'integer',
            'dependent_count' => 'integer',
            'children_count' => 'integer',
            'schooling_children_count' => 'integer',
            'dropout_children_count' => 'integer',
            'elderly_count' => 'integer',
            'disabled_member_count' => 'integer',
            'unemployed_member_count' => 'integer',
        ];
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

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class);
    }

    public function businessField(): BelongsTo
    {
        return $this->belongsTo(BusinessField::class);
    }
}
