<?php

namespace App\Http\Services;

use App\Models\City\City;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * docs/prd/feature/15-master-mustahik.md. list() menerapkan scoping wilayah (BR-MHK-09) lewat
 * OrganizationUnitAccessService — SELALU dipanggil dengan $user, sama pola DonaturService.
 * create()/update()/transitionStatus() WAJIB audit (data ekonomi/kerentanan Mustahik
 * sensitif, §7 PRD) lewat AuditService DI DALAM transaction yang sama (BR-AUD-03/04),
 * pakai TransactionRetry (skill msd-laravel-db-transaction) karena >1 insert/update atomic
 * (mustahik + audit_logs).
 */
class MustahikService
{
    protected $headerLog = '[MustahikService] => ';

    protected $channelLog = 'frontend';

    /** Kolom sumber BR-MHK-07 — urutan dipakai juga sebagai daftar trigger rekalkulasi. */
    private const INCOME_SOURCE_COLUMNS = ['primary_income', 'additional_income', 'spouse_income', 'family_member_income'];

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private FileUploadService $fileUploadService,
        private AuditService $auditService,
    ) {}

    /**
     * Daftar Mustahik di Gerai yang boleh diakses user. Pencarian hanya nama dan kode karena kolom
     * identitas terenkripsi.
     *
     * @param  array{status?: ?string, country_id?: ?int, province_id?: ?int, city_id?: ?int, outlet_id?: ?int, search?: ?string}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = Mustahik::query()->whereIn('outlet_id', $this->accessibleOutletIds($user));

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

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];

            // name/mustahik_code (FR-MHK-01) — bukan nik/no_kk/phone (terenkripsi, BR-MHK-05/06).
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('mustahik_code', 'like', "%{$search}%");
            });
        }

        return $query->latest('id')->paginate($size, ['*'], 'page', $page);
    }

    /**
     * ID Gerai dalam scope user. Kosong berarti user tidak boleh melihat Mustahik mana pun.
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

    public function show(Mustahik $mustahik): Mustahik
    {
        return $mustahik;
    }

    /** BR-MHK-03: Mustahik baru selalu `active`, field `status` dari input diabaikan. */
    public function create(array $attributes): Mustahik
    {
        $traceId = TraceId::current();

        $this->validateGeographyHierarchy($attributes);

        $attributes['status'] = Mustahik::STATUS_ACTIVE;
        $attributes['total_family_income'] = $this->computeTotalFamilyIncome($attributes);

        $mustahik = TransactionRetry::run(function () use ($attributes) {
            $attributes['mustahik_code'] = $this->generateUniqueCode();

            $mustahik = $this->retryOnCodeCollision($attributes);

            $this->auditService->log('mustahik.created', $mustahik, null, $mustahik->getAttributes());

            return $mustahik;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'mustahik_id' => $mustahik->id]
        );

        return $mustahik;
    }

    /**
     * Mengubah Mustahik dan menghitung ulang total penghasilan keluarga. `status` dan
     * `mustahik_code` diabaikan di sini.
     */
    public function update(Mustahik $mustahik, array $attributes): Mustahik
    {
        $traceId = TraceId::current();

        unset($attributes['status'], $attributes['mustahik_code'], $attributes['total_family_income']);

        $this->validateGeographyHierarchy([
            'country_id' => $attributes['country_id'] ?? $mustahik->country_id,
            'province_id' => $attributes['province_id'] ?? $mustahik->province_id,
            'city_id' => $attributes['city_id'] ?? $mustahik->city_id,
            'outlet_id' => $attributes['outlet_id'] ?? $mustahik->outlet_id,
        ]);

        // BR-MHK-07: rekalkulasi memakai nilai existing untuk kolom sumber yang TIDAK
        // ikut dikirim di request ini, bukan hanya field yang diubah.
        $incomeInputs = [];
        foreach (self::INCOME_SOURCE_COLUMNS as $column) {
            $incomeInputs[$column] = array_key_exists($column, $attributes) ? $attributes[$column] : $mustahik->{$column};
        }
        $attributes['total_family_income'] = $this->computeTotalFamilyIncome($incomeInputs);

        $mustahik = TransactionRetry::run(function () use ($mustahik, $attributes) {
            $mustahik->update($attributes);
            $changes = $mustahik->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                $old = array_intersect_key($mustahik->getPrevious(), $changes);
                $this->auditService->log('mustahik.updated', $mustahik, $old, $changes);
            }

            return $mustahik;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'mustahik_id' => $mustahik->id]
        );

        return $mustahik->fresh();
    }

    /** BR-MHK-13: transisi status dibatasi ke permission mustahik.manage (dicek di Policy/Controller). */
    public function transitionStatus(Mustahik $mustahik, string $status): Mustahik
    {
        $traceId = TraceId::current();

        $mustahik = TransactionRetry::run(function () use ($mustahik, $status) {
            $old = ['status' => $mustahik->status];
            $mustahik->update(['status' => $status]);

            $this->auditService->log('mustahik.status_changed', $mustahik, $old, ['status' => $status]);

            return $mustahik;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'TRANSITION_STATUS => '.$traceId.' => transitionStatus : SUCCESS',
            ['trace_id' => $traceId, 'mustahik_id' => $mustahik->id, 'status' => $status]
        );

        return $mustahik;
    }

    public function uploadHomePhoto(Mustahik $mustahik, UploadedFile $file): Mustahik
    {
        return $this->replacePhoto($mustahik, $file, 'home_photo');
    }

    public function uploadProfilePhoto(Mustahik $mustahik, UploadedFile $file): Mustahik
    {
        return $this->replacePhoto($mustahik, $file, 'profile_photo');
    }

    public function uploadKtpPhoto(Mustahik $mustahik, UploadedFile $file): Mustahik
    {
        return $this->replacePhoto($mustahik, $file, 'ktp_photo');
    }

    public function uploadKkPhoto(Mustahik $mustahik, UploadedFile $file): Mustahik
    {
        return $this->replacePhoto($mustahik, $file, 'kk_photo');
    }

    /**
     * Hapus file lama SETELAH file baru sukses tersimpan (skill msd-laravel-upload §7).
     * BR-MHK-11: seluruh foto Mustahik (termasuk home/profile) disk PRIVAT — kategori
     * 'document' (bukan 'image' seperti home_photo Donatur), beda dari DonaturService.
     */
    private function replacePhoto(Mustahik $mustahik, UploadedFile $file, string $prefix): Mustahik
    {
        $traceId = TraceId::current();

        $oldDisk = $mustahik->{"{$prefix}_disk"};
        $oldPath = $mustahik->{"{$prefix}_path"};

        $result = $this->fileUploadService->store($file, 'document', 'mustahiks');

        $mustahik->update([
            "{$prefix}_disk" => $result->disk,
            "{$prefix}_path" => $result->path,
            "{$prefix}_original_name" => $result->originalName,
        ]);

        if ($oldPath) {
            $this->fileUploadService->delete($oldDisk, $oldPath);
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPLOAD_PHOTO => '.$traceId.' => replacePhoto : SUCCESS',
            ['trace_id' => $traceId, 'mustahik_id' => $mustahik->id, 'field' => $prefix]
        );

        return $mustahik->fresh();
    }

    /** BR-MHK-07/FR-MHK-08: total_family_income = jumlah 4 kolom sumber, null diperlakukan 0. */
    private function computeTotalFamilyIncome(array $attributes): float
    {
        $total = 0.0;

        foreach (self::INCOME_SOURCE_COLUMNS as $column) {
            $total += (float) ($attributes[$column] ?? 0);
        }

        return round($total, 2);
    }

    /** BR-MHK-01: outlet->city->province->country harus konsisten, bukan 4 FK lepas. */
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
            $code = 'MHK-'.Str::padLeft((string) random_int(1, 999999), 6, '0');
        } while (Mustahik::query()->where('mustahik_code', $code)->exists());

        return $code;
    }

    /** Jaga-jaga race condition unique constraint (BR-MHK-02) — retry sekali dengan kode baru. */
    private function retryOnCodeCollision(array $attributes, int $attemptsLeft = 3): Mustahik
    {
        try {
            return Mustahik::query()->create($attributes);
        } catch (QueryException $exception) {
            if ($attemptsLeft <= 0 || ! str_contains($exception->getMessage(), 'mustahik_code')) {
                throw $exception;
            }

            $attributes['mustahik_code'] = $this->generateUniqueCode();

            return $this->retryOnCodeCollision($attributes, $attemptsLeft - 1);
        }
    }
}
