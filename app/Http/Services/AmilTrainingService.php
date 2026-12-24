<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilTraining\AmilTraining;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\Log;

/**
 * Tambah, ubah, dan hapus pelatihan Amil. Setiap perubahan ditulis ke Audit Trail dalam
 * transaction yang sama.
 */
class AmilTrainingService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilTrainingService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /** Membuat pelatihan Amil beserta Audit Trail dalam satu transaction. */
    public function create(Amil $amil, array $attributes): AmilTraining
    {
        $traceId = TraceId::current();

        // BR-AUD-03/04: audit ditulis di transaction yang sama dengan mutasinya.
        $training = TransactionRetry::run(function () use ($amil, $attributes) {
            $training = $amil->trainings()->create($attributes);

            $this->auditService->log('amil.training.created', $training, null, $training->getAttributes(), null, $amil->user_id);

            return $training;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_training_id' => $training->id]
        );

        return $training;
    }

    /** Mengubah pelatihan Amil. Audit Trail hanya memuat field yang berubah. */
    public function update(AmilTraining $training, array $attributes): AmilTraining
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($training, $attributes) {
            $training->update($attributes);
            $changes = $training->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                // BR-ACT-10: getPrevious() = nilai mentah SEBELUM update, hanya field yang berubah.
                $old = array_intersect_key($training->getPrevious(), $changes);
                $this->auditService->log('amil.training.updated', $training, $old, $changes, null, $training->amil?->user_id);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_training_id' => $training->id]
        );

        return $training->fresh();
    }

    /** Menghapus pelatihan Amil. Nilai terakhirnya disimpan di Audit Trail. */
    public function delete(AmilTraining $training): void
    {
        $traceId = TraceId::current();
        $trainingId = $training->id;

        TransactionRetry::run(function () use ($training) {
            $old = $training->getAttributes();
            $training->delete();

            $this->auditService->log('amil.training.deleted', $training, $old, null, null, $training->amil?->user_id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_training_id' => $trainingId]
        );
    }
}
