<?php

namespace App\Http\Services;

use App\Models\City\City;
use App\Models\Donatur\Donatur;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * docs/prd/feature/14-master-donatur.md. list() menerapkan scoping wilayah (BR-DNT-13) lewat
 * OrganizationUnitAccessService — SELALU dipanggil dengan $user, tidak ada jalur list tanpa
 * scope (beda dari master data global seperti DonaturType yang tidak di-scope).
 * create()/update()/transitionStatus() WAJIB audit (data identitas & status Donatur sensitif,
 * §7 PRD) lewat AuditService DI DALAM transaction yang sama (BR-AUD-03/04), pakai
 * TransactionRetry (skill msd-laravel-db-transaction) — pola identik dengan MustahikService.
 */
class DonaturService
{
    protected $headerLog = '[DonaturService] => ';

    protected $channelLog = 'frontend';

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private FileUploadService $fileUploadService,
        private AuditService $auditService,
        private OrganizationUnitService $organizationUnitService,
    ) {}

    /**
     * Daftar Donatur di Gerai yang boleh diakses user. Pencarian mencakup nama, email, dan
     * telepon.
     *
     * @param  array{status?: ?string, donatur_category_id?: ?int, country_id?: ?int, province_id?: ?int, city_id?: ?int, outlet_id?: ?int, search?: ?string}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = Donatur::query()->whereIn('outlet_id', $this->accessibleOutletIds($user));

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['country_id'] ?? null)) {
            $query->where('country_id', $filters['country_id']);
        }

        if (filled($filters['province_id'] ?? null)) {
            $query->where('province_id', $filters['province_id']);
        }

        if (filled($filters['city_id'] ?? null)) {
            $query->where('city_id', $filters['city_id']);
        }

        if (filled($filters['outlet_id'] ?? null)) {
            $query->where('outlet_id', $filters['outlet_id']);
        }

        // FR-DNT-13 / AC-DNT-25: filter per Kategori Donatur.
        if (filled($filters['donatur_category_id'] ?? null)) {
            $query->whereHas('categories', fn ($query) => $query->whereKey($filters['donatur_category_id']));
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];

            // name/email/phone (FR-DNT-02, dikonfirmasi) — bukan donatur_code/NIK/NPWP.
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query->with('categories')->latest('id')->paginate($size, ['*'], 'page', $page);
    }

    /**
     * ID Gerai dalam scope user. Kosong berarti user tidak boleh melihat Donatur mana pun.
     *
     * @return Collection<int, int>
     */
    public function accessibleOutletIds(User $user): Collection
    {
        $accessibleUnitIds = $this->accessService->accessibleUnitIds($user);

        if ($accessibleUnitIds->isEmpty()) {
            return collect();
        }

        return OrganizationUnit::query()
            ->whereIn('id', $accessibleUnitIds)
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->pluck('outlet_id');
    }

    public function show(Donatur $donatur): Donatur
    {
        return $donatur->load('categories');
    }

    /** BR-DNT-08: Donatur baru selalu `active`, field `status` dari input diabaikan. */
    public function create(array $attributes): Donatur
    {
        $traceId = TraceId::current();

        $this->validateGeographyHierarchy($attributes);

        $attributes['status'] = Donatur::STATUS_ACTIVE;
        $categoryIds = $this->normalizeCategoryIds($attributes['donatur_category_ids'] ?? []);
        unset($attributes['donatur_category_ids']);

        $donatur = TransactionRetry::run(function () use ($attributes, $categoryIds) {
            $donatur = $this->retryOnCodeCollision(function () use ($attributes) {
                $attributes['donatur_code'] = $this->generateUniqueCode();

                return Donatur::query()->create($attributes);
            });

            $this->syncCategories($donatur, $categoryIds);

            $this->auditService->log(
                'donatur.created',
                $donatur,
                null,
                $donatur->getAttributes() + ['donatur_category_ids' => $categoryIds],
            );

            return $donatur;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'donatur_id' => $donatur->id]
        );

        return $donatur->load('categories');
    }

    /**
     * PRD 22 FR-PHM-06 (Tambah Donatur cepat): lengkapi atribut modal (nama, no HP, jenis,
     * Kategori, outlet) jadi atribut create() PRD 14. Outlet diambil dari unit pencatat
     * bila unit itu Gerai, kalau tidak wajib dipilih user. Negara/Provinsi/Kota diturunkan
     * dari outlet (BR-DNT-03-05 otomatis konsisten), alamat dibiarkan kosong. Scope outlet
     * tetap dicek pemanggil lewat DonaturPolicy::canCreateForOutlet() sebelum create().
     */
    public function quickCreateAttributes(array $attributes): array
    {
        $unitId = $attributes['organization_unit_id'] ?? null;
        unset($attributes['organization_unit_id']);

        $outletFromUnit = $unitId !== null
            ? OrganizationUnit::query()
                ->whereKey($unitId)
                ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
                ->value('outlet_id')
            : null;

        if ($outletFromUnit !== null) {
            $attributes['outlet_id'] = (int) $outletFromUnit;
        }

        $outlet = filled($attributes['outlet_id'] ?? null)
            ? Outlet::query()->with('city.province')->find($attributes['outlet_id'])
            : null;

        if ($outlet === null) {
            throw ValidationException::withMessages([
                'data.attributes.outlet_id' => [__('validation.required', ['attribute' => __('validation.attributes.outlet_id')])],
            ]);
        }

        return $attributes + [
            'address' => null,
            'city_id' => $outlet->city_id,
            'province_id' => $outlet->city->province_id,
            'country_id' => $outlet->city->province->country_id,
        ];
    }

    /**
     * Pilihan outlet modal Tambah Donatur cepat: Gerai aktif dalam scope user (BR-DNT-13),
     * dipersempit ke Gerai di bawah unit pencatat bila `$organizationUnitId` diisi.
     *
     * @return array{outlets: EloquentCollection<int, Outlet>, fixed: bool}
     */
    public function quickOutletOptions(User $user, ?int $organizationUnitId): array
    {
        $outletIds = $this->accessibleOutletIds($user);
        $fixed = false;

        if ($organizationUnitId !== null) {
            $unit = OrganizationUnit::query()->find($organizationUnitId, ['id', 'unit_type', 'outlet_id']);
            $fixed = $unit?->unit_type === OrganizationUnit::TYPE_OUTLET;

            $unitOutletIds = $unit === null ? collect() : OrganizationUnit::query()
                ->whereIn('id', $this->organizationUnitService->descendantIdsWithSelf($unit->id))
                ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
                ->pluck('outlet_id');

            $outletIds = $outletIds->intersect($unitOutletIds)->values();
        }

        $outlets = Outlet::query()
            ->whereIn('id', $outletIds)
            ->when(! $fixed, fn ($query) => $query->where('is_active', true))
            ->orderBy('name')
            ->get();

        return ['outlets' => $outlets, 'fixed' => $fixed && $outlets->isNotEmpty()];
    }

    /**
     * Mengubah Donatur dan kategorinya dalam satu transaction. `status` dan `donatur_code`
     * diabaikan di sini.
     */
    public function update(Donatur $donatur, array $attributes): Donatur
    {
        $traceId = TraceId::current();

        unset($attributes['status'], $attributes['donatur_code']);

        // null = kategori tidak dikirim (PATCH parsial), kategori lama dibiarkan.
        $categoryIds = array_key_exists('donatur_category_ids', $attributes)
            ? $this->normalizeCategoryIds($attributes['donatur_category_ids'])
            : null;
        unset($attributes['donatur_category_ids']);

        $this->validateGeographyHierarchy([
            'country_id' => $attributes['country_id'] ?? $donatur->country_id,
            'province_id' => $attributes['province_id'] ?? $donatur->province_id,
            'city_id' => $attributes['city_id'] ?? $donatur->city_id,
            'outlet_id' => $attributes['outlet_id'] ?? $donatur->outlet_id,
        ]);

        $donatur = TransactionRetry::run(function () use ($donatur, $attributes, $categoryIds) {
            // getOriginal() TIDAK bisa dipakai SETELAH update() — Eloquent men-sync $original
            // ke nilai baru saat save(), jadi nilai lama harus diambil SEBELUM update() dipanggil.
            $before = $donatur->getAttributes();

            $donatur->update($attributes);
            $changes = $donatur->getChanges();
            unset($changes['updated_at']);

            $old = array_intersect_key($before, $changes);

            if ($categoryIds !== null) {
                $previousIds = $this->categoryIds($donatur);

                if ($previousIds !== $categoryIds) {
                    $this->syncCategories($donatur, $categoryIds);
                    $old['donatur_category_ids'] = $previousIds;
                    $changes['donatur_category_ids'] = $categoryIds;
                }
            }

            if (! empty($changes)) {
                $this->auditService->log('donatur.updated', $donatur, $old, $changes);
            }

            return $donatur;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'donatur_id' => $donatur->id]
        );

        return $donatur->fresh()->load('categories');
    }

    /** BR-DNT-14: transisi status dibatasi ke permission donatur.manage (dicek di Policy/Controller). */
    public function transitionStatus(Donatur $donatur, string $status): Donatur
    {
        $traceId = TraceId::current();

        $donatur = TransactionRetry::run(function () use ($donatur, $status) {
            $old = ['status' => $donatur->status];
            $donatur->update(['status' => $status]);

            $this->auditService->log('donatur.status_changed', $donatur, $old, ['status' => $status]);

            return $donatur;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'TRANSITION_STATUS => '.$traceId.' => transitionStatus : SUCCESS',
            ['trace_id' => $traceId, 'donatur_id' => $donatur->id, 'status' => $status]
        );

        return $donatur;
    }

    public function uploadHomePhoto(Donatur $donatur, UploadedFile $file): Donatur
    {
        return $this->replacePhoto($donatur, $file, 'image', 'home_photo');
    }

    public function uploadKtpPhoto(Donatur $donatur, UploadedFile $file): Donatur
    {
        return $this->replacePhoto($donatur, $file, 'document', 'ktp_photo');
    }

    public function uploadKkPhoto(Donatur $donatur, UploadedFile $file): Donatur
    {
        return $this->replacePhoto($donatur, $file, 'document', 'kk_photo');
    }

    /** Hapus file lama SETELAH file baru sukses tersimpan (skill msd-laravel-upload §7). */
    private function replacePhoto(Donatur $donatur, UploadedFile $file, string $category, string $prefix): Donatur
    {
        $traceId = TraceId::current();

        $oldDisk = $donatur->{"{$prefix}_disk"};
        $oldPath = $donatur->{"{$prefix}_path"};

        $result = $this->fileUploadService->store($file, $category, 'donaturs');

        $donatur->update([
            "{$prefix}_disk" => $result->disk,
            "{$prefix}_path" => $result->path,
            "{$prefix}_original_name" => $result->originalName,
        ]);

        if ($oldPath) {
            $this->fileUploadService->delete($oldDisk, $oldPath);
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPLOAD_PHOTO => '.$traceId.' => replacePhoto : SUCCESS',
            ['trace_id' => $traceId, 'donatur_id' => $donatur->id, 'field' => $prefix]
        );

        return $donatur->fresh();
    }

    /** BR-DNT-03-05: outlet->city->province->country harus konsisten, bukan 4 FK lepas. */
    /**
     * FR-DNT-13: samakan kategori Donatur dengan pilihan admin. Kategori yang tetap dipilih
     * TIDAK disentuh, supaya `source`/`added_at` asal (mis. hasil auto-add transaksi) tetap.
     * Kategori yang dilepas boleh berasal dari transaksi (OQ-DNT-19, dikonfirmasi).
     *
     * @param  list<int>  $categoryIds
     */
    private function syncCategories(Donatur $donatur, array $categoryIds): void
    {
        $currentIds = $this->categoryIds($donatur);

        $removed = array_values(array_diff($currentIds, $categoryIds));
        $added = array_values(array_diff($categoryIds, $currentIds));

        if ($removed !== []) {
            $donatur->categories()->detach($removed);
        }

        if ($added !== []) {
            $now = now();

            $donatur->categories()->attach(array_fill_keys($added, [
                'source' => Donatur::CATEGORY_SOURCE_MANUAL,
                'added_at' => $now,
            ]));
        }

        $donatur->unsetRelation('categories');
    }

    /** @return list<int> */
    private function categoryIds(Donatur $donatur): array
    {
        return $this->normalizeCategoryIds(
            $donatur->categories()->pluck('donatur_categories.id')->all(),
        );
    }

    /** @return list<int> urut naik, unik — supaya perbandingan & audit stabil. */
    private function normalizeCategoryIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    /** Memastikan Gerai, Kota, Provinsi, dan Negara yang dipilih saling berinduk dengan benar. */
    private function validateGeographyHierarchy(array $attributes): void
    {
        $outlet = Outlet::query()->find($attributes['outlet_id'] ?? null);

        if ($outlet === null) {
            throw ValidationException::withMessages([
                'data.attributes.outlet_id' => [__('errors.location.outlet_not_found')],
            ]);
        }

        if ((int) $outlet->city_id !== (int) ($attributes['city_id'] ?? null)) {
            throw ValidationException::withMessages([
                'data.attributes.city_id' => [__('errors.location.city_mismatch')],
            ]);
        }

        $city = City::query()->findOrFail($outlet->city_id);

        if ((int) $city->province_id !== (int) ($attributes['province_id'] ?? null)) {
            throw ValidationException::withMessages([
                'data.attributes.province_id' => [__('errors.location.province_mismatch')],
            ]);
        }

        $province = Province::query()->findOrFail($city->province_id);

        if ((int) $province->country_id !== (int) ($attributes['country_id'] ?? null)) {
            throw ValidationException::withMessages([
                'data.attributes.country_id' => [__('errors.location.country_mismatch')],
            ]);
        }
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'DNR-'.Str::padLeft((string) random_int(1, 999999), 6, '0');
        } while (Donatur::query()->where('donatur_code', $code)->exists());

        return $code;
    }

    /** Jaga-jaga race condition unique constraint (BR-DNT-11) — retry sekali dengan kode baru. */
    private function retryOnCodeCollision(callable $create, int $attemptsLeft = 3): Donatur
    {
        try {
            return $create();
        } catch (QueryException $exception) {
            if ($attemptsLeft <= 0 || ! str_contains($exception->getMessage(), 'donatur_code')) {
                throw $exception;
            }

            return $this->retryOnCodeCollision($create, $attemptsLeft - 1);
        }
    }
}
