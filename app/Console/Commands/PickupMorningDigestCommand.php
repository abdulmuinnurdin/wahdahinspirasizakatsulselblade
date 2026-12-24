<?php

namespace App\Console\Commands;

use App\Http\Services\PickupMorningDigestService;
use App\Support\TraceId;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/** docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10: ringkasan pagi Petugas Penjemputan via scheduler. */
class PickupMorningDigestCommand extends Command
{
    protected $signature = 'penghimpunan:pickup-morning-digest {--date= : Tanggal "hari ini" (Y-m-d); default hari ini di zona waktu config pickup-digest.timezone}';

    protected $description = 'Kirim ringkasan pagi (jadwal hari ini + Terlambat) ke setiap Petugas Penjemputan';

    protected $headerLog = '[PickupMorningDigestCommand] => ';

    protected $channelLog = 'cron';

    public function handle(PickupMorningDigestService $service): int
    {
        $traceId = TraceId::generate();
        $date = $this->resolveDate();

        if ($date === null) {
            $this->error('Invalid --date, expected Y-m-d.');

            return self::INVALID;
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : RUN',
            ['trace_id' => $traceId, 'date' => $date]
        );

        $dispatched = $service->dispatchForDate($date);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : SUCCESS',
            ['trace_id' => $traceId, 'date' => $date, 'dispatched' => $dispatched]
        );

        return self::SUCCESS;
    }

    /**
     * Tanggal acuan dari opsi `--date`, default hari ini. Mengembalikan null kalau formatnya bukan
     * Y-m-d yang valid.
     */
    private function resolveDate(): ?string
    {
        $option = $this->option('date');

        if (blank($option)) {
            return PickupMorningDigestService::todayIn();
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $option);
        } catch (Throwable) {
            return null;
        }

        return $parsed !== null && $parsed->format('Y-m-d') === $option ? $option : null;
    }
}
