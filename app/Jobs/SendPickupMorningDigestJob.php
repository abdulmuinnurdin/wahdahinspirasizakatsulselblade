<?php

namespace App\Jobs;

use App\Http\Services\PickupMorningDigestService;
use App\Models\Amil\Amil;
use App\Notifications\PickupMorningDigestNotification;
use App\Support\TraceId;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Kirim satu Notifikasi ringkasan pagi ke satu Petugas Penjemputan untuk satu tanggal
 * (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10).
 *
 * - ShouldBeUnique per (petugas, tanggal) mencegah dua job berjalan bersamaan.
 * - Penanda "sudah terkirim" di cache (TTL 2 hari) mencegah kirim ulang di hari yang sama
 *   saat command dijalankan ulang, karena lock unik dilepas begitu job selesai.
 * - Jumlah dihitung ulang saat job jalan; nol → tidak dikirim. Akun Terhapus dilewati.
 */
class SendPickupMorningDigestJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, Queueable;

    protected $headerLog = '[SendPickupMorningDigestJob] => ';

    protected $channelLog = 'queue';

    public int $uniqueFor;

    public function __construct(
        public int $amilId,
        public string $date,
        public string $traceId = '',
    ) {
        $this->traceId = $traceId ?: TraceId::current();
        $this->uniqueFor = (int) config('queue-uniqueness.default_ttl_seconds');
    }

    public function uniqueId(): string
    {
        return 'pickup-morning-digest:'.$this->amilId.':'.$this->date;
    }

    public static function sentMarkerKey(int $amilId, string $date): string
    {
        return 'pickup-morning-digest:sent:'.$amilId.':'.$date;
    }

    public function handle(PickupMorningDigestService $service): void
    {
        TraceId::set($this->traceId);
        $context = ['trace_id' => $this->traceId, 'amil_id' => $this->amilId, 'date' => $this->date];
        $markerKey = self::sentMarkerKey($this->amilId, $this->date);

        if (Cache::has($markerKey)) {
            $this->logSkip('SKIPPED_DUPLICATE', $context);

            return;
        }

        $user = Amil::query()->with('user')->find($this->amilId)?->user;

        if ($user === null || $user->trashed()) {
            $this->logSkip('SKIPPED_NO_RECIPIENT', $context);

            return;
        }

        $counts = $service->countsForAmil($this->amilId, $this->date);

        if ($counts['today'] + $counts['overdue'] === 0) {
            $this->logSkip('SKIPPED_EMPTY', $context);

            return;
        }

        $user->notify(new PickupMorningDigestNotification($counts['today'], $counts['overdue'], $this->date));
        Cache::put($markerKey, true, now()->addDays(2));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$this->traceId.' => handle : SUCCESS',
            [...$context, 'today' => $counts['today'], 'overdue' => $counts['overdue']]
        );
    }

    /** @param array<string, mixed> $context */
    private function logSkip(string $status, array $context): void
    {
        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$this->traceId.' => handle : '.$status,
            $context
        );
    }
}
