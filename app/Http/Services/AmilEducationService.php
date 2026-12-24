<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilEducation\AmilEducation;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\Log;

/**
 * Tambah, ubah, dan hapus riwayat pendidikan Amil. Setiap perubahan ditulis ke Audit Trail dalam
 * transaction yang sama.
 */
class AmilEducationService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilEducationService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /** Membuat riwayat pendidikan Amil beserta Audit Trail dalam satu transaction. */
    public function create(Amil $amil, array $attributes): AmilEducation
    {
        $traceId = TraceId::current();

        // BR-AUD-03/04: audit ditulis di transaction yang sama dengan mutasinya.
        $education = TransactionRetry::run(function () use ($amil, $attributes) {
            $education = $amil->educations()->create($attributes);

            $this->auditService->log('amil.education.created', $education, null, $education->getAttributes(), null, $amil->user_id);

            return $education;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_education_id' => $education->id]
        );

        return $education->loadMissing('educationLevel');
    }

    /** Mengubah riwayat pendidikan Amil. Audit Trail hanya memuat field yang berubah. */
    public function update(AmilEducation $education, array $attributes): AmilEducation
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($education, $attributes) {
            $education->update($attributes);
            $changes = $education->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                // BR-ACT-10: getPrevious() = nilai mentah SEBELUM update, hanya field yang berubah.
                $old = array_intersect_key($education->getPrevious(), $changes);
                $this->auditService->log('amil.education.updated', $education, $old, $changes, null, $education->amil?->user_id);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_education_id' => $education->id]
        );

        return $education->fresh()->loadMissing('educationLevel');
    }

    /** Menghapus riwayat pendidikan Amil. Nilai terakhirnya disimpan di Audit Trail. */
    public function delete(AmilEducation $education): void
    {
        $traceId = TraceId::current();
        $educationId = $education->id;

        TransactionRetry::run(function () use ($education) {
            $old = $education->getAttributes();
            $education->delete();

            $this->auditService->log('amil.education.deleted', $education, $old, null, null, $education->amil?->user_id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_education_id' => $educationId]
        );
    }
}
