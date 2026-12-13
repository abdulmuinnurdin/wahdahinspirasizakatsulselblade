<?php

namespace App\Console\Commands;

use App\Http\Services\ProgramDisbursementApprovalService;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Support\TraceId;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * BR-PRG-10c: approver yang kehilangan permission/akses setelah barisnya `pending` diganti
 * otomatis. Keputusan approve/reject sudah memicu sync; command ini menangkap SPP yang
 * tidak sedang disentuh siapa pun supaya tidak macet menunggu approver yang sudah hilang.
 */
class SyncProgramDisbursementApprovalsCommand extends Command
{
    protected $signature = 'program:sync-disbursement-approvals';

    protected $description = 'Ganti approver SPP yang kehilangan hak dan lewati tier tanpa approver';

    protected $headerLog = '[SyncProgramDisbursementApprovalsCommand] => ';

    protected $channelLog = 'cron';

    public function handle(ProgramDisbursementApprovalService $service): int
    {
        $traceId = TraceId::generate();
        $processed = 0;

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : RUN',
            ['trace_id' => $traceId]
        );

        ProgramDisbursement::query()
            ->whereIn('status', ProgramDisbursement::IN_PROGRESS_STATUSES)
            ->whereNotNull('current_tier_organization_unit_id')
            ->chunkById(100, function ($disbursements) use ($service, &$processed) {
                foreach ($disbursements as $disbursement) {
                    $service->sync($disbursement);
                    $processed++;
                }
            });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : SUCCESS',
            ['trace_id' => $traceId, 'processed' => $processed]
        );

        return self::SUCCESS;
    }
}
