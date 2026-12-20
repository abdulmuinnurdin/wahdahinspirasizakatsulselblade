<?php

namespace App\Console\Commands;

use App\Support\TraceId;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Store `database` hanya menghapus baris kedaluwarsa saat key-nya dibaca lagi. Key versi
 * lama (pola versioned key, msd-laravel-caching §5) tidak pernah dibaca lagi, jadi tanpa
 * command ini tabel cache terus membesar.
 */
class PruneExpiredCacheCommand extends Command
{
    protected $signature = 'cache:prune-expired';

    protected $description = 'Hapus baris cache kedaluwarsa dari store database';

    protected $headerLog = '[PruneExpiredCacheCommand] => ';

    protected $channelLog = 'cron';

    public function handle(): int
    {
        $traceId = TraceId::generate();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : RUN',
            ['trace_id' => $traceId]
        );

        $deleted = 0;

        if (Cache::getStore() instanceof DatabaseStore) {
            $config = config('cache.stores.'.Cache::getDefaultDriver());

            $deleted = DB::connection($config['connection'] ?? null)
                ->table($config['table'])
                ->where('expiration', '<=', now()->getTimestamp())
                ->delete();
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : SUCCESS',
            ['trace_id' => $traceId, 'deleted' => $deleted]
        );

        return self::SUCCESS;
    }
}
