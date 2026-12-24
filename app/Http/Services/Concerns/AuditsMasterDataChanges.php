<?php

namespace App\Http\Services\Concerns;

use App\Http\Services\AuditService;
use App\Support\TransactionRetry;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Perubahan Data master data (docs/prd/feature/09-audit-trail.md FR-ACT-05, §17.2): event
 * `master.{entity}.created|updated|activated|deactivated`, ditulis di dalam
 * TransactionRetry::run() yang sama dengan mutasinya, jadi rollback ikut membatalkan log.
 *
 * Dua tingkat pemakaian:
 * - createAudited()/updateAudited()/setActiveAudited(): mutasi satu model + audit dalam satu
 *   transaction, untuk service master data yang polos.
 * - auditMasterData*(): hanya mencatat, untuk service yang sudah membuka transaction sendiri
 *   (mis. PositionService yang ikut menyimpan relasi).
 *
 * Unit Pemilik Log tidak diisi di sini: model master data menandai diri GlobalMasterData,
 * sehingga AuditOwnerUnitResolver menyimpan NULL atau unit wilayah yang dipetakan (BR-ACT-16).
 * Invalidasi cache list tetap lewat InvalidatesMasterDataCache (DB::afterCommit).
 */
trait AuditsMasterDataChanges
{
    private const AUDIT_IGNORED_FIELDS = ['created_at', 'updated_at'];

    /** Nama entity snake_case sesuai katalog §17.2, mis. `employment_type`. */
    abstract protected function masterDataAuditEntity(): string;

    /**
     * @template TModel of Model
     *
     * @param  Closure(): TModel  $create
     * @return TModel
     */
    protected function createAudited(Closure $create): Model
    {
        return TransactionRetry::run(function () use ($create) {
            $model = $create();

            $this->auditMasterDataCreated($model);

            return $model;
        });
    }

    /**
     * @template TModel of Model
     *
     * @param  TModel  $model
     * @return TModel
     */
    protected function updateAudited(Model $model, array $attributes): Model
    {
        TransactionRetry::run(function () use ($model, $attributes) {
            $model->update($attributes);

            $this->auditMasterDataUpdated($model);
        });

        return $model;
    }

    /**
     * @template TModel of Model
     *
     * @param  TModel  $model
     * @return TModel
     */
    protected function setActiveAudited(Model $model, bool $isActive): Model
    {
        TransactionRetry::run(function () use ($model, $isActive) {
            $model->update(['is_active' => $isActive]);

            $this->auditMasterDataStatusChanged($model, $isActive);
        });

        return $model;
    }

    /** @param  array<string, mixed>  $extraNew  Nilai di luar kolom model, mis. relasi. */
    protected function auditMasterDataCreated(Model $model, array $extraNew = []): void
    {
        $this->masterDataAuditService()->log(
            $this->masterDataAuditEvent('created'),
            $model,
            null,
            Arr::except($model->getAttributes(), self::AUDIT_IGNORED_FIELDS) + $extraNew,
        );
    }

    /**
     * Dipanggil setelah save(): old_values dari getPrevious(), hanya field yang berubah
     * (BR-ACT-10). Tanpa perubahan tidak ada Perubahan Data, jadi tidak ada baris.
     *
     * @param  array<string, mixed>  $extraOld  Nilai lama di luar kolom model, mis. relasi.
     * @param  array<string, mixed>  $extraNew  Nilai baru pasangannya.
     */
    protected function auditMasterDataUpdated(Model $model, array $extraOld = [], array $extraNew = []): void
    {
        $changes = Arr::except($model->getChanges(), self::AUDIT_IGNORED_FIELDS) + $extraNew;

        if ($changes === []) {
            return;
        }

        $this->masterDataAuditService()->log(
            $this->masterDataAuditEvent('updated'),
            $model,
            array_intersect_key($model->getPrevious(), $changes) + $extraOld,
            $changes,
        );
    }

    /** Hanya status lama/baru; mengaktifkan data yang sudah aktif tidak menulis baris. */
    protected function auditMasterDataStatusChanged(Model $model, bool $isActive): void
    {
        if (! $model->wasChanged('is_active')) {
            return;
        }

        $this->masterDataAuditService()->log(
            $this->masterDataAuditEvent($isActive ? 'activated' : 'deactivated'),
            $model,
            ['is_active' => ! $isActive],
            ['is_active' => $isActive],
        );
    }

    private function masterDataAuditEvent(string $action): string
    {
        return 'master.'.$this->masterDataAuditEntity().'.'.$action;
    }

    private function masterDataAuditService(): AuditService
    {
        return app(AuditService::class);
    }
}
