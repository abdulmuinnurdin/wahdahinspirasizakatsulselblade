<?php

namespace App\Console\Commands;

use App\Http\Services\ExpiryReminderService;
use App\Support\TraceId;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** docs/prd/feature/12-expiry-reminder.md FR-EXP-01: scan harian via scheduler. */
class ExpiryReminderCommand extends Command
{
    protected $signature = 'simpeg:expiry-reminder';

    protected $description = 'Scan data yang akan kadaluarsa H-30 dan kirim reminder';

    protected $headerLog = '[ExpiryReminderCommand] => ';

    protected $channelLog = 'cron';

    public function handle(ExpiryReminderService $service): int
    {
        $traceId = TraceId::generate();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : RUN',
            ['trace_id' => $traceId]
        );

        $matched = $service->scanAndNotify();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : SUCCESS',
            ['trace_id' => $traceId, 'matched' => $matched]
        );

        return self::SUCCESS;
    }
}
