<?php

namespace App\Models\OrganizationUnit;

use App\Http\Services\FileUploadService;
use App\Models\City\City;
use App\Models\Concerns\InvalidatesAccessScopeCache;
use App\Models\Country\Country;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use Database\Factories\OrganizationUnit\OrganizationUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\App;

/**
 * Unit organisasi berjenjang: Global, Negara, Provinsi, Kota, Gerai. Dasar pembatasan akses data
 * per wilayah.
 */
#[Fillable(['parent_id', 'unit_type', 'code', 'name', 'country_id', 'province_id', 'city_id', 'outlet_id', 'is_active', 'logo_path'])]
class OrganizationUnit extends Model
{
    /** @use HasFactory<OrganizationUnitFactory> */
    use HasFactory, InvalidatesAccessScopeCache;

    /**
     * Hapus file logo fisik saat unit dihapus, supaya tidak jadi orphan di disk
     * (./.claude/skills/msd-laravel-upload/SKILL.md bagian 7), sama seperti User::booted().
     */
    protected static function booted(): void
    {
        static::deleting(function (OrganizationUnit $unit) {
            if ($unit->logo_path) {
                App::make(FileUploadService::class)
                    ->delete(config('upload.categories.image.disk'), $unit->logo_path);
            }
        });
    }

    public const TYPE_GLOBAL = 'global';

    public const TYPE_COUNTRY = 'country';

    public const TYPE_PROVINCE = 'province';

    public const TYPE_CITY = 'city';

    public const TYPE_OUTLET = 'outlet';

    /**
     * Peta unit_type anak => daftar unit_type parent yang valid (BR-ORG-02/03/04/12).
     * Array kosong = unit ini tidak boleh punya parent sama sekali (selalu root).
     * `country` BUKAN selalu root murni: root-nya opsional (lihat ROOT_ALLOWED_TYPES) —
     * boleh tanpa parent (negara berdiri sendiri) ATAU punya parent `global` (negara di
     * bawah organisasi pusat, BR-ORG-12).
     */
    public const EXPECTED_PARENT_TYPE = [
        self::TYPE_GLOBAL => [],
        self::TYPE_COUNTRY => [self::TYPE_GLOBAL],
        self::TYPE_PROVINCE => [self::TYPE_COUNTRY],
        self::TYPE_CITY => [self::TYPE_PROVINCE],
        self::TYPE_OUTLET => [self::TYPE_CITY],
    ];

    /** unit_type yang boleh dibuat tanpa parent (root) — BR-ORG-01/11. */
    public const ROOT_ALLOWED_TYPES = [self::TYPE_GLOBAL, self::TYPE_COUNTRY];

    /** Label unit_type sesuai locale aktif, untuk pesan error/tampilan (msd-laravel-i18n). */
    public static function unitTypeLabel(string $unitType): string
    {
        $key = "master-data.organization_units.unit_types.{$unitType}";

        return trans()->has($key) ? __($key) : $unitType;
    }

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

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return App::make(FileUploadService::class)
            ->publicUrl(config('upload.categories.image.disk'), $this->logo_path);
    }
}
