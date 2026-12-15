<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilEmployment\AmilEmployment;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Orkestrasi Employment (.prd/feature/08-employment.md). */
class EmploymentService
{
    /**
     * @var string
     */
    protected $headerLog = '[EmploymentService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /** FR-EMP-03: riwayat employment (aktif + histori) milik satu Amil. */
    public function listForAmil(Amil $amil): Collection
    {
        return $amil->employments()
            ->with('employmentType')
            ->orderByDesc('starts_at')
            ->get();
    }

    /** BR-EMP-06: maksimal 1 employment aktif per amil. */
    public function create(Amil $amil, array $attributes): AmilEmployment
    {
        $traceId = TraceId::current();

        $hasActive = $amil->employments()->where('status', AmilEmployment::STATUS_ACTIVE)->exists();

        if ($hasActive) {
            throw ValidationException::withMessages(['employment_type_id' => 'Amil ini sudah punya employment aktif — akhiri dulu sebelum membuat yang baru (BR-EMP-06).']);
        }

        $employment = TransactionRetry::run(function () use ($amil, $attributes) {
            $employment = $amil->employments()->create([
                ...$attributes,
                'starts_at' => $attributes['starts_at'] ?? now()->toDateString(),
                'status' => AmilEmployment::STATUS_ACTIVE,
            ]);

            $this->auditService->log('employment.created', $employment, null, $employment->getAttributes());

            return $employment;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_employment_id' => $employment->id]
        );

        return $employment->loadMissing('employmentType');
    }

    /** FR-EMP-02: BR-EMP-05 — tidak menghapus/mengubah histori assignment terkait. */
    public function end(AmilEmployment $employment, ?string $endsAt = null): AmilEmployment
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($employment, $endsAt) {
            $old = ['status' => $employment->status, 'ends_at' => $employment->ends_at];

            $employment->update([
                'status' => AmilEmployment::STATUS_ENDED,
                'ends_at' => $endsAt ?? now()->toDateString(),
            ]);

            $this->auditService->log('employment.updated', $employment, $old, [
                'status' => $employment->status, 'ends_at' => $employment->ends_at,
            ]);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'END => '.$traceId.' => end : SUCCESS',
            ['trace_id' => $traceId, 'amil_employment_id' => $employment->id]
        );

        return $employment->fresh()->loadMissing('employmentType');
    }
}
