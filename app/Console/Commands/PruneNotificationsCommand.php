<?php

namespace App\Console\Commands;

use App\Support\TraceId;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Log;

/** Retensi Notifikasi (PRD 21 Q9/Q9a): sudah maupun belum dibaca, dihapus setelah N hari. */
class PruneNotificationsCommand extends Command
{
    protected $signature = 'notifications:prune';

    protected $description = 'Hapus Notifikasi yang lebih tua dari masa retensi';

    protected $headerLog = '[PruneNotificationsCommand] => ';

    protected $channelLog = 'cron';

    public function handle(): int
    {
        $traceId = TraceId::generate();
        $cutoff = now()->subDays(config('notification.retention_days'));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : RUN',
            ['trace_id' => $traceId, 'cutoff' => $cutoff->toDateTimeString()]
        );

        $deleted = DatabaseNotification::query()->where('created_at', '<', $cutoff)->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : SUCCESS',
            ['trace_id' => $traceId, 'deleted' => $deleted]
        );

        return self::SUCCESS;
    }
}
