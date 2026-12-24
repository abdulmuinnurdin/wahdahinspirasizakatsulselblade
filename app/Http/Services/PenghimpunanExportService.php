<?php

namespace App\Http\Services;

use App\Exports\DonationTransactionExport;
use App\Exports\PickupScheduleExport;
use App\Exports\ZiscoContainerExport;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export Excel List/History Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §15
 * CR-E-01..05): sinkron seperti export Audit Trail, query dari service listing yang sama
 * (scope unit + filter aktif), lalu dicatat sebagai Aktivitas `download` /
 * `penghimpunan.exported` dengan jumlah baris dan NAMA filter saja (tanpa nilai pencarian).
 */
class PenghimpunanExportService
{
    public const ACTIVITY = 'penghimpunan.exported';

    /** @var string */
    protected $headerLog = '[PenghimpunanExportService] => ';

    /** @var string */
    protected $channelLog = 'frontend';

    public function __construct(private UserActivityLogger $activityLogger) {}

    /**
     * List Donasi Program, History Pundi/Kotak (filter zisco_container_id), dan History Donasi
     * Donatur (filter donatur_id).
     *
     * @param  array<string, mixed>  $filters
     */
    public function transactions(User $viewer, array $filters): BinaryFileResponse
    {
        return $this->download(
            'EXPORT_TRANSACTIONS',
            $viewer,
            new DonationTransactionExport($viewer, $filters),
            __('penghimpunan.exports.transactions_file', ['date' => $this->today()]),
            $filters,
            $this->transactionMenuKey($filters),
        );
    }

    /**
     * Export Excel daftar Pundi Sedekah atau Kotak Amal, sesuai `type` pada filter.
     *
     * @param  array<string, mixed>  $filters  `type` sudah dikunci ke jenis halaman
     */
    public function containers(User $viewer, array $filters): BinaryFileResponse
    {
        $type = (string) $filters['type'];

        return $this->download(
            'EXPORT_CONTAINERS',
            $viewer,
            new ZiscoContainerExport($viewer, $filters),
            __('penghimpunan.exports.containers_file', ['type' => $this->containerSlug($type), 'date' => $this->today()]),
            $filters,
            'penghimpunan.'.$this->containerSlug($type).'.index',
        );
    }

    /** @param  array<string, mixed>  $filters */
    public function schedules(User $viewer, array $filters): BinaryFileResponse
    {
        return $this->download(
            'EXPORT_SCHEDULES',
            $viewer,
            new PickupScheduleExport($viewer, $filters),
            __('penghimpunan.exports.schedules_file', ['date' => $this->today()]),
            $filters,
            'penghimpunan.pickup-schedules.index',
        );
    }

    /**
     * Membuat file Excel lalu mencatat unduhannya sebagai Aktivitas: jumlah baris dan nama filter,
     * tanpa nilai filternya.
     *
     * @param  array<string, mixed>  $filters
     */
    private function download(string $function, User $viewer, FromQuery $export, string $fileName, array $filters, string $menuKey): BinaryFileResponse
    {
        $rows = $export->query()->reorder()->count();
        $filterNames = array_keys(array_filter($filters, fn ($value) => filled($value) && $value !== false));

        $response = Excel::download($export, $fileName, ExcelWriter::XLSX);

        $this->activityLogger->record(
            category: UserActivityLog::CATEGORY_DOWNLOAD,
            actor: $viewer,
            activity: self::ACTIVITY,
            menuKey: $menuKey,
            statusCode: $response->getStatusCode(),
            metadata: ['export_rows' => $rows, 'filters' => $filterNames, 'file_type' => 'xlsx'],
        );

        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.$function.' => '.$traceId.' => exportPenghimpunan : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $viewer->id, 'rows' => $rows, 'filters' => $filterNames],
        );

        return $response;
    }

    /**
     * Menu asal export untuk label Aktivitas: History Donatur, History Pundi/Kotak, atau List
     * Donasi Program.
     *
     * @param  array<string, mixed>  $filters
     */
    private function transactionMenuKey(array $filters): string
    {
        if (filled($filters['donatur_id'] ?? null)) {
            return 'donatur.index';
        }

        if (filled($filters['zisco_container_id'] ?? null)) {
            $type = ZiscoContainer::query()->whereKey($filters['zisco_container_id'])->value('type');

            if ($type !== null) {
                return 'penghimpunan.'.$this->containerSlug($type).'.index';
            }
        }

        return 'penghimpunan.program-transactions.index';
    }

    private function containerSlug(string $type): string
    {
        return $type === ZiscoContainer::TYPE_KOTAK_AMAL ? 'kotak-amal' : 'pundi';
    }

    private function today(): string
    {
        return now(config('api-format.timezone'))->format('Y-m-d');
    }
}
