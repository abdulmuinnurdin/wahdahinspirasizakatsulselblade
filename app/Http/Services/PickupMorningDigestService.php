<?php

namespace App\Http\Services;

use App\Jobs\SendPickupMorningDigestJob;
use App\Models\PickupSchedule\PickupSchedule;
use App\Support\TraceId;
use Carbon\CarbonImmutable;
use Illuminate\Bus\UniqueLock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Ringkasan pagi Petugas Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10).
 * Read-only terhadap `pickup_schedules`: hanya menghitung jadwal `scheduled` per petugas,
 * dipisah "hari ini" (`scheduled_date` = $date) dan Terlambat (`scheduled_date` < $date,
 * definisi sama dengan PickupSchedule::isOverdue()). Akun Terhapus dilewati di query.
 */
class PickupMorningDigestService
{
    protected $headerLog = '[PickupMorningDigestService] => ';

    protected $channelLog = 'cron';

    /** Satu job per petugas yang punya jadwal hari ini/terlambat. Mengembalikan jumlah job yang di-dispatch. */
    public function dispatchForDate(string $date): int
    {
        $traceId = TraceId::current();
        $dispatched = 0;

        foreach ($this->countsQuery($date)->get() as $row) {
            if ((int) $row->today_count + (int) $row->overdue_count === 0) {
                continue;
            }

            $job = new SendPickupMorningDigestJob((int) $row->amil_id, $date, $traceId);

            if ($this->isAlreadyQueued($job)) {
                Log::channel('queue')->info(
                    $this->headerLog.'DISPATCH => '.$traceId.' => dispatchForDate : SKIPPED_DUPLICATE',
                    ['trace_id' => $traceId, 'amil_id' => (int) $row->amil_id, 'date' => $date]
                );

                continue;
            }

            dispatch($job);
            $dispatched++;
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DISPATCH_FOR_DATE => '.$traceId.' => dispatchForDate : SUCCESS',
            ['trace_id' => $traceId, 'date' => $date, 'dispatched' => $dispatched]
        );

        return $dispatched;
    }

    /** @return array{today: int, overdue: int} */
    public function countsForAmil(int $amilId, string $date): array
    {
        $row = $this->countsQuery($date)->where('pickup_schedules.amil_id', $amilId)->first();

        return [
            'today' => (int) ($row->today_count ?? 0),
            'overdue' => (int) ($row->overdue_count ?? 0),
        ];
    }

    /**
     * Rentang tanggal (bukan DATE()) supaya index (amil_id, status, scheduled_date) terpakai
     * dan aman untuk nilai tersimpan `Y-m-d` maupun `Y-m-d H:i:s`.
     *
     * @return Builder<PickupSchedule>
     */
    private function countsQuery(string $date): Builder
    {
        $nextDay = CarbonImmutable::parse($date)->addDay()->toDateString();

        return PickupSchedule::query()
            ->where('pickup_schedules.status', PickupSchedule::STATUS_SCHEDULED)
            ->join('amils', 'amils.id', '=', 'pickup_schedules.amil_id')
            ->join('users', 'users.id', '=', 'amils.user_id')
            ->whereNull('users.deleted_at')
            ->where('pickup_schedules.scheduled_date', '<', $nextDay)
            ->groupBy('pickup_schedules.amil_id')
            ->select('pickup_schedules.amil_id')
            ->selectRaw(
                'SUM(CASE WHEN pickup_schedules.scheduled_date >= ? THEN 1 ELSE 0 END) AS today_count',
                [$date]
            )
            ->selectRaw(
                'SUM(CASE WHEN pickup_schedules.scheduled_date < ? THEN 1 ELSE 0 END) AS overdue_count',
                [$date]
            )
            ->orderBy('pickup_schedules.amil_id');
    }

    /**
     * Laravel diam-diam tidak mendispatch job unik yang lock-nya masih dipegang; cek lebih dulu
     * supaya skip-nya ter-log (msd-laravel-queue-uniqueness §5). Lock tetap dikelola Laravel.
     */
    private function isAlreadyQueued(SendPickupMorningDigestJob $job): bool
    {
        $lock = Cache::lock(UniqueLock::getKey($job), 1);

        if (! $lock->get()) {
            return true;
        }

        $lock->release();

        return false;
    }

    /** Tanggal "hari ini" menurut zona waktu ringkasan pagi (config pickup-digest.timezone). */
    public static function todayIn(?string $timezone = null): string
    {
        return CarbonImmutable::now($timezone ?? config('pickup-digest.timezone'))->toDateString();
    }
}
