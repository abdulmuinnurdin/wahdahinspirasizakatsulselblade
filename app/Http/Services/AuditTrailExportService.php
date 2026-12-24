<?php

namespace App\Http\Services;

use App\Exports\AuditLogExport;
use App\Exports\UserActivityLogExport;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export Excel kedua tab Audit Trail (docs/prd/feature/09-audit-trail.md FR-ACT-07, §25 D-07):
 * diproses langsung (tanpa queue), query dari service listing yang sama (scope unit + filter
 * aktif), lalu dicatat sebagai Aktivitas `download` / `audit.exported` dengan jumlah baris dan
 * NAMA filter saja (BR-ACT-04). Tidak ada transaction di sini, jadi pencatatan tidak ikut
 * rollback apa pun (kontrak UserActivityLogger).
 */
class AuditTrailExportService
{
    public const ACTIVITY = 'audit.exported';

    public const MENU_KEY = 'administration.audit-logs';

    /** @var string */
    protected $headerLog = '[AuditTrailExportService] => ';

    /** @var string */
    protected $channelLog = 'frontend';

    public function __construct(private UserActivityLogger $activityLogger) {}

    /** @param  array<string, string|int|null>  $filters */
    public function activities(User $viewer, array $filters): BinaryFileResponse
    {
        return $this->download(
            'EXPORT_ACTIVITIES',
            $viewer,
            new UserActivityLogExport($viewer, $filters),
            $this->fileName('audit-activities', $filters),
            $filters,
        );
    }

    /** @param  array<string, string|int|null>  $filters */
    public function changes(User $viewer, array $filters): BinaryFileResponse
    {
        return $this->download(
            'EXPORT_CHANGES',
            $viewer,
            new AuditLogExport($viewer, $filters),
            $this->fileName('audit-changes', $filters),
            $filters,
        );
    }

    /**
     * Membuat file Excel lalu mencatat unduhannya sebagai Aktivitas: jumlah baris dan nama filter,
     * tanpa nilai filternya.
     *
     * @param  array<string, string|int|null>  $filters
     */
    private function download(string $function, User $viewer, FromQuery $export, string $fileName, array $filters): BinaryFileResponse
    {
        $rows = $export->query()->reorder()->count();
        $filterNames = array_keys(array_filter($filters, fn ($value) => filled($value)));

        $response = Excel::download($export, $fileName, ExcelWriter::XLSX);

        $this->activityLogger->record(
            category: UserActivityLog::CATEGORY_DOWNLOAD,
            actor: $viewer,
            activity: self::ACTIVITY,
            menuKey: self::MENU_KEY,
            statusCode: $response->getStatusCode(),
            metadata: ['export_rows' => $rows, 'filters' => $filterNames, 'file_type' => 'xlsx'],
        );

        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.$function.' => '.$traceId.' => exportAuditTrail : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $viewer->id, 'rows' => $rows, 'filters' => $filterNames],
        );

        return $response;
    }

    /**
     * Nama file memuat rentang tanggal; export lewat trace ID tanpa tanggal (§25 D-15) memakai
     * trace ID yang sudah tervalidasi UUID.
     *
     * @param  array<string, string|int|null>  $filters
     */
    private function fileName(string $prefix, array $filters): string
    {
        $source = ($filters['source'] ?? null) === 'archive' ? '-archive' : '';
        $scope = filled($filters['date_from'] ?? null)
            ? "{$filters['date_from']}_{$filters['date_to']}"
            : "trace-{$filters['trace_id']}";

        return "{$prefix}{$source}_{$scope}.xlsx";
    }
}
