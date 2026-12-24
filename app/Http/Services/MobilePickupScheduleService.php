<?php

namespace App\Http\Services;

use App\Models\PickupSchedule\PickupSchedule;
use App\Support\TraceId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Kebutuhan khusus aplikasi Android Petugas Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-11 butir 1–3) yang belum dipenuhi PickupScheduleService: "Jadwal saya" (jadwal yang
 * petugasnya Amil milik user, tanpa scope unit selain penugasan, BR-PHM-13), ringkasan jumlah,
 * dan detail jadwal dengan lokasi + History ringkas Pundi/Kotak. Catat hasil/tunda tetap lewat
 * PickupResultService (endpoint result yang sudah ada).
 *
 * Read-only: tidak ada tulis ke database di service ini.
 */
class MobilePickupScheduleService
{
    /**
     * @var string
     */
    protected $headerLog = '[MobilePickupScheduleService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'api';

    public const PERIOD_TODAY = 'today';

    public const PERIOD_OVERDUE = 'overdue';

    public const PERIOD_UPCOMING = 'upcoming';

    public const PERIODS = [self::PERIOD_TODAY, self::PERIOD_OVERDUE, self::PERIOD_UPCOMING];

    /** Relasi detail: Donatur beserta lokasi (alamat, kota, koordinat, telepon) untuk navigasi petugas. */
    public const DETAIL_RELATIONS = [
        'ziscoContainer:id,type,code,status,status_changed_at,status_note,donatur_id,organization_unit_id,pickup_interval_days,preferred_amil_id,placed_at,location_note,created_at',
        'ziscoContainer.donatur:id,donatur_code,name,donatur_type_id,address,phone,latitude,longitude,city_id',
        'ziscoContainer.donatur.city:id,name',
        'ziscoContainer.organizationUnit:id,name',
        'amil:id,code,full_name',
        'collectedByAmil:id,code,full_name',
    ];

    public function __construct(
        private PickupScheduleService $scheduleService,
        private ZiscoContainerService $containerService,
    ) {}

    /**
     * Jadwal milik petugas. `period`: today/overdue/upcoming (hanya jadwal terbuka); filter
     * lain (rentang tanggal, status, jenis, cari) sama dengan list web (FR-PHM-05).
     *
     * @param  array{period?: ?string, date_from?: ?string, date_to?: ?string, status?: ?string, type?: ?string, search?: ?string}  $filters
     */
    public function mine(int $amilId, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $traceId = TraceId::current();

        $query = PickupSchedule::query()
            ->where('pickup_schedules.amil_id', $amilId)
            ->with(PickupScheduleService::RELATIONS);

        $this->applyPeriod($query, $filters['period'] ?? null);

        // amil_id dikunci ke petugas login; filter unit/petugas lain tidak dipakai di mobile.
        $this->scheduleService->applyFilters($query, [
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'status' => $filters['status'] ?? null,
            'type' => $filters['type'] ?? null,
            'search' => $filters['search'] ?? null,
        ]);

        $paginator = $query->orderBy('scheduled_date')->orderBy('id')->paginate($size, ['*'], 'page', $page);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'MINE => '.$traceId.' => mine : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amilId, 'filters' => array_filter($filters, 'filled'), 'total' => $paginator->total()]
        );

        return $paginator;
    }

    /**
     * Ringkasan jumlah untuk beranda aplikasi: jadwal terbuka hari ini / Terlambat / mendatang,
     * dan yang selesai hari ini beserta total nominalnya. Satu query agregat; rentang tanggal
     * (bukan DATE()) supaya index (amil_id, status, scheduled_date) terpakai.
     *
     * @return array{today: int, overdue: int, upcoming: int, completed_today: int, collected_today: string}
     */
    public function summary(int $amilId): array
    {
        $traceId = TraceId::current();
        $today = today()->toDateString();
        $tomorrow = today()->addDay()->toDateString();
        $open = PickupSchedule::STATUS_SCHEDULED;
        $completed = PickupSchedule::STATUS_COMPLETED;

        $row = PickupSchedule::query()
            ->where('amil_id', $amilId)
            ->selectRaw('SUM(CASE WHEN status = ? AND scheduled_date >= ? AND scheduled_date < ? THEN 1 ELSE 0 END) AS today_count', [$open, $today, $tomorrow])
            ->selectRaw('SUM(CASE WHEN status = ? AND scheduled_date < ? THEN 1 ELSE 0 END) AS overdue_count', [$open, $today])
            ->selectRaw('SUM(CASE WHEN status = ? AND scheduled_date >= ? THEN 1 ELSE 0 END) AS upcoming_count', [$open, $tomorrow])
            ->selectRaw('SUM(CASE WHEN status = ? AND completed_at >= ? AND completed_at < ? THEN 1 ELSE 0 END) AS completed_today_count', [$completed, $today, $tomorrow])
            ->selectRaw('SUM(CASE WHEN status = ? AND completed_at >= ? AND completed_at < ? THEN collected_amount ELSE 0 END) AS collected_today_sum', [$completed, $today, $tomorrow])
            ->toBase()
            ->first();

        $summary = [
            'today' => (int) ($row->today_count ?? 0),
            'overdue' => (int) ($row->overdue_count ?? 0),
            'upcoming' => (int) ($row->upcoming_count ?? 0),
            'completed_today' => (int) ($row->completed_today_count ?? 0),
            'collected_today' => number_format((float) ($row->collected_today_sum ?? 0), 2, '.', ''),
        ];

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SUMMARY => '.$traceId.' => summary : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amilId, ...$summary]
        );

        return $summary;
    }

    /**
     * Detail jadwal + History ringkas Pundi/Kotak: jadwal lain terbaru (semua status, beserta
     * nominal terjemput), tanpa daftar transaksi, karena petugas bisa berasal dari unit di bawah
     * unit pemilik dan tidak selalu berhak melihat transaksi unit itu (BR-PHM-01/13).
     *
     * @return array{schedule: PickupSchedule, history: Collection<int, PickupSchedule>, history_total: int}
     */
    public function detail(PickupSchedule $schedule): array
    {
        $schedule->loadMissing(self::DETAIL_RELATIONS);
        $size = (int) config('masterdata.page_size.mobile_pickup_history');

        // +1 karena jadwal yang sedang dibuka ikut terambil dan dibuang dari history.
        $paginator = $this->containerService->pickupSchedules($schedule->ziscoContainer, $size + 1, 1);
        $history = $paginator->getCollection()
            ->reject(fn (PickupSchedule $item) => $item->id === $schedule->id)
            ->take($size)
            ->values();

        return [
            'schedule' => $schedule,
            'history' => $history,
            'history_total' => max($paginator->total() - 1, 0),
        ];
    }

    /**
     * Membatasi jadwal terbuka ke hari ini, Terlambat, atau mendatang. Periode lain tidak
     * menyaring apa pun.
     *
     * @param  Builder<PickupSchedule>  $query
     */
    private function applyPeriod(Builder $query, ?string $period): void
    {
        $today = today()->toDateString();
        $tomorrow = today()->addDay()->toDateString();

        match ($period) {
            self::PERIOD_TODAY => $query->open()->where('scheduled_date', '>=', $today)->where('scheduled_date', '<', $tomorrow),
            self::PERIOD_OVERDUE => $query->open()->where('scheduled_date', '<', $today),
            self::PERIOD_UPCOMING => $query->open()->where('scheduled_date', '>=', $tomorrow),
            default => null,
        };
    }
}
