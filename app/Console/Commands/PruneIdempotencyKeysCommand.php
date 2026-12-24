<?php

namespace App\Console\Commands;

use App\Models\IdempotencyKey\IdempotencyKey;
use App\Support\TraceId;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Menghapus Idempotency-Key yang lewat masa berlakunya. Dijadwalkan tiap jam di
 * routes/console.php.
 */
class PruneIdempotencyKeysCommand extends Command
{
    protected $signature = 'idempotency:prune';

    protected $description = 'Hapus Idempotency-Key yang sudah kedaluwarsa';

    protected $headerLog = '[PruneIdempotencyKeysCommand] => ';

    protected $channelLog = 'cron';

    public function handle(): int
    {
        $traceId = TraceId::generate();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : RUN',
            ['trace_id' => $traceId]
        );

        $deleted = IdempotencyKey::query()->where('expires_at', '<', now())->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : SUCCESS',
            ['trace_id' => $traceId, 'deleted' => $deleted]
        );

        return self::SUCCESS;
    }
}
