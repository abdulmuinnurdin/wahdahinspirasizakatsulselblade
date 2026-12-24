<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilCertification\AmilCertification;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\Log;

/**
 * Tambah, ubah, dan hapus sertifikasi Amil. Setiap perubahan ditulis ke Audit Trail dalam
 * transaction yang sama.
 */
class AmilCertificationService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilCertificationService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /** Membuat sertifikasi Amil beserta Audit Trail dalam satu transaction. */
    public function create(Amil $amil, array $attributes): AmilCertification
    {
        $traceId = TraceId::current();

        // BR-AUD-03/04: audit ditulis di transaction yang sama dengan mutasinya.
        $certification = TransactionRetry::run(function () use ($amil, $attributes) {
            $certification = $amil->certifications()->create($attributes);

            $this->auditService->log('amil.certification.created', $certification, null, $certification->getAttributes(), null, $amil->user_id);

            return $certification;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_certification_id' => $certification->id]
        );

        return $certification;
    }

    /** Mengubah sertifikasi Amil. Audit Trail hanya memuat field yang berubah. */
    public function update(AmilCertification $certification, array $attributes): AmilCertification
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($certification, $attributes) {
            $certification->update($attributes);
            $changes = $certification->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                // BR-ACT-10: getPrevious() = nilai mentah SEBELUM update, hanya field yang berubah.
                $old = array_intersect_key($certification->getPrevious(), $changes);
                $this->auditService->log('amil.certification.updated', $certification, $old, $changes, null, $certification->amil?->user_id);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_certification_id' => $certification->id]
        );

        return $certification->fresh();
    }

    /** Menghapus sertifikasi Amil. Nilai terakhirnya disimpan di Audit Trail. */
    public function delete(AmilCertification $certification): void
    {
        $traceId = TraceId::current();
        $certificationId = $certification->id;

        TransactionRetry::run(function () use ($certification) {
            $old = $certification->getAttributes();
            $certification->delete();

            $this->auditService->log('amil.certification.deleted', $certification, $old, null, null, $certification->amil?->user_id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_certification_id' => $certificationId]
        );
    }
}
