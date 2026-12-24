<?php

namespace App\Models\Donatur;

use App\Models\BusinessField\BusinessField;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\EducationLevel\EducationLevel;
use App\Models\Occupation\Occupation;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Traits\HasEncryptedRouteBinding;
use Database\Factories\Donatur\DonaturFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * docs/prd/feature/14-master-donatur.md §3.2. `nik`/`npwp` Mode A (encrypt-only, tanpa
 * blind-index — dikonfirmasi). `phone`/`email` SENGAJA plaintext (butuh LIKE search,
 * lihat §9 PRD) — JANGAN tambahkan cast encrypted ke keduanya tanpa diskusi ulang.
 */
#[Fillable([
    'donatur_code', 'donatur_type_id', 'name', 'address', 'phone', 'email', 'status',
    'country_id', 'province_id', 'city_id', 'outlet_id',
    'latitude', 'longitude', 'gender', 'birth_place', 'birth_date',
    'nik', 'npwp', 'npwz', 'wiz_information_source',
    'occupation_id', 'company_name', 'job_title', 'business_field_id', 'income', 'education_level_id',
    // Diisi hanya oleh DonaturService::replacePhoto() — FormRequest create/update tidak
    // memvalidasi kolom ini, jadi tidak bisa di-mass-assign dari input client.
    'home_photo_disk', 'home_photo_path', 'home_photo_original_name',
    'ktp_photo_disk', 'ktp_photo_path', 'ktp_photo_original_name',
    'kk_photo_disk', 'kk_photo_path', 'kk_photo_original_name',
])]
class Donatur extends Model
{
    /** @use HasFactory<DonaturFactory> */
    use HasEncryptedRouteBinding, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_BLOCKED = 'blocked';

    /** Asal kategori di pivot donatur_donatur_category (§16.3 PRD 14). */
    public const CATEGORY_SOURCE_MANUAL = 'manual';

    public const CATEGORY_SOURCE_TRANSACTION = 'transaction';

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'npwp' => 'encrypted',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'income' => 'decimal:2',
            'birth_date' => 'date',
        ];
    }

    public function donaturType(): BelongsTo
    {
        return $this->belongsTo(DonaturType::class);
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

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    /** Kategori Donatur (FR-DNT-13), termasuk yang sudah nonaktif (BR-DNT-16). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(DonaturCategory::class, 'donatur_donatur_category')
            ->withPivot(['source', 'added_at'])
            ->orderBy('donatur_categories.name');
    }
}
