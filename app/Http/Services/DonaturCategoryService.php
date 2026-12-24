<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\JsonApi\JsonApi;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Support\TraceId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Kelola master data Kategori Donatur: daftar, tambah, ubah, dan aktif/nonaktif. Setiap perubahan
 * ditulis ke Audit Trail dalam transaction yang sama.
 */
class DonaturCategoryService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[DonaturCategoryService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private AuditService $auditService) {}

    protected function masterDataAuditEntity(): string
    {
        return 'donatur_category';
    }

    protected function masterDataCacheModel(): string
    {
        return DonaturCategory::class;
    }

    /**
     * Daftar Kategori Donatur (paginate, di-cache). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = DonaturCategory::query();

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (array_key_exists('search', $filters) && filled($filters['search'])) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(DonaturCategory $donaturCategory): DonaturCategory
    {
        return $donaturCategory;
    }

    /** Membuat Kategori Donatur beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): DonaturCategory
    {
        $traceId = TraceId::current();

        $donaturCategory = $this->createAudited(fn () => DonaturCategory::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'donatur_category_id' => $donaturCategory->id]
        );

        return $donaturCategory;
    }

    /**
     * Mengubah Kategori Donatur beserta Audit Trail. Menonaktifkan lewat jalur ini tetap melewati
     * ensureCanDeactivate().
     */
    public function update(DonaturCategory $donaturCategory, array $attributes): DonaturCategory
    {
        $traceId = TraceId::current();

        if (array_key_exists('is_active', $attributes) && ! $attributes['is_active']) {
            $this->ensureCanDeactivate($donaturCategory, 'UPDATE', 'update');
        }

        $this->updateAudited($donaturCategory, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'donatur_category_id' => $donaturCategory->id]
        );

        return $donaturCategory;
    }

    public function activate(DonaturCategory $donaturCategory): DonaturCategory
    {
        return $this->setActive($donaturCategory, true);
    }

    public function deactivate(DonaturCategory $donaturCategory): DonaturCategory
    {
        $this->ensureCanDeactivate($donaturCategory, 'DEACTIVATE', 'deactivate');

        return $this->setActive($donaturCategory, false);
    }

    /** BR-DNT-24: kategori Jenis Dana (fund_type terisi) tidak boleh dinonaktifkan. */
    private function ensureCanDeactivate(DonaturCategory $donaturCategory, string $action, string $function): void
    {
        if (! $donaturCategory->isFundType()) {
            return;
        }

        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.$action.' => '.$traceId.' => '.$function.' : REJECTED_FUND_TYPE',
            ['trace_id' => $traceId, 'donatur_category_id' => $donaturCategory->id, 'fund_type' => $donaturCategory->fund_type]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', __('errors.donatur.category_fund_type_cannot_deactivate')),
        ]], 409));
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(DonaturCategory $donaturCategory, bool $isActive): DonaturCategory
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($donaturCategory, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'donatur_category_id' => $donaturCategory->id, 'is_active' => $isActive]
        );

        return $donaturCategory;
    }

    /**
     * FR-DNT-14 — dipanggil modul Transaksi Donasi saat transaksi BERHASIL, untuk
     * transaksi yang terikat Campaign. Dana tidak terikat (`campaign_id = null`) tidak
     * menambah kategori (BR-DNT-19).
     *
     * @return bool true kalau kategori baru ditambahkan ke Donatur.
     */
    public function attachFromCampaign(Donatur $donatur, ?ProgramCampaign $campaign, ?Model $sourceTransaction = null): bool
    {
        if ($campaign === null) {
            return false;
        }

        return $this->attachFromProgram($donatur, $campaign->program, $sourceTransaction);
    }

    /**
     * Tambahkan kategori Program ke Donatur kalau belum dimiliki (BR-DNT-18..21).
     *
     * - Hanya menambah, tidak pernah menghapus/mengganti kategori lain.
     * - Idempotent & aman dipanggil bersamaan: insertOrIgnore di atas primary key
     *   (donatur_id, donatur_category_id), bukan cek-lalu-insert (BR-DNT-20).
     * - WAJIB dipanggil di dalam DB transaction pencatatan transaksi donasi, supaya
     *   kategori ikut batal kalau transaksi gagal. DB::transaction() di sini hanya
     *   menjadi savepoint saat sudah di dalam transaction pemanggil.
     * - Kategori Program yang sudah NONAKTIF dilewati, tidak ditambahkan (BR-DNT-19,
     *   dikonfirmasi user 2026-12-21).
     */
    public function attachFromProgram(Donatur $donatur, ?Program $program, ?Model $sourceTransaction = null): bool
    {
        $categoryId = $program?->donatur_category_id;

        if (! $categoryId) {
            return false;
        }

        $traceId = TraceId::current();

        if (! DonaturCategory::query()->whereKey($categoryId)->where('is_active', true)->exists()) {
            Log::channel($this->channelLog)->info(
                $this->headerLog.'ATTACH_FROM_PROGRAM => '.$traceId.' => attachFromProgram : SKIPPED_INACTIVE_CATEGORY',
                [
                    'trace_id' => $traceId,
                    'donatur_id' => $donatur->getKey(),
                    'program_id' => $program->getKey(),
                    'donatur_category_id' => $categoryId,
                ]
            );

            return false;
        }

        $added = DB::transaction(function () use ($donatur, $program, $categoryId, $sourceTransaction) {
            $inserted = DB::table('donatur_donatur_category')->insertOrIgnore([
                'donatur_id' => $donatur->getKey(),
                'donatur_category_id' => $categoryId,
                'source' => Donatur::CATEGORY_SOURCE_TRANSACTION,
                'added_at' => now(),
            ]);

            if ($inserted === 0) {
                return false;
            }

            $this->auditService->log('donatur.category_added', $donatur, null, [
                'donatur_category_id' => $categoryId,
                'source' => Donatur::CATEGORY_SOURCE_TRANSACTION,
                'program_id' => $program->getKey(),
                'transaction_type' => $sourceTransaction ? $sourceTransaction::class : null,
                'transaction_id' => $sourceTransaction?->getKey(),
            ]);

            return true;
        });

        $donatur->unsetRelation('categories');

        Log::channel($this->channelLog)->info(
            $this->headerLog.'ATTACH_FROM_PROGRAM => '.$traceId.' => attachFromProgram : '.($added ? 'ADDED' : 'SKIPPED_ALREADY_OWNED'),
            [
                'trace_id' => $traceId,
                'donatur_id' => $donatur->getKey(),
                'program_id' => $program->getKey(),
                'donatur_category_id' => $categoryId,
            ]
        );

        return $added;
    }
}
